<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Service;

use App\Modules\Billing\Domain\Entity\Payment;
use App\Modules\Billing\Domain\Entity\Plan;
use App\Modules\Billing\Domain\Entity\StripeEvent;
use App\Modules\Billing\Domain\Entity\Subscription;
use App\Modules\Billing\Infrastructure\Repository\PlanRepository;
use App\Modules\Billing\Infrastructure\Repository\SubscriptionRepository;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Identity\Infrastructure\Repository\UserRepository;
use App\Modules\Shared\Domain\Enum\PlanTier;
use App\Modules\Shared\Domain\Exception\DomainException;
use App\Modules\Shared\Domain\Service\AuditLoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use Symfony\Component\Uid\Uuid;

final class StripeWebhookService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly PlanRepository $planRepository,
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly string $stripeSecretKey,
        private readonly string $stripeWebhookSecret,
        private readonly string $frontendUrl,
    ) {
    }

    /**
     * Creates a Stripe Checkout session strictly using server-side plan price IDs and currency.
     *
     * @return array{checkoutUrl: string, sessionId: string}
     */
    public function createCheckoutSession(User $user, PlanTier $tier, string $interval): array
    {
        if ($tier === PlanTier::FREE) {
            throw new DomainException('Le forfait gratuit ne nécessite pas de paiement.', 'INVALID_CHECKOUT_PLAN', 400);
        }

        $plan = $this->planRepository->findByTier($tier);
        if ($plan === null || !$plan->isActive()) {
            throw new DomainException('Forfait indisponible.', 'PLAN_NOT_FOUND', 404);
        }

        $priceId = $interval === 'yearly' ? $plan->getStripePriceIdYearly() : $plan->getStripePriceIdMonthly();
        if ($priceId === null || $priceId === '') {
            throw new DomainException('Tarif Stripe non configuré pour ce forfait.', 'STRIPE_PRICE_MISSING', 500);
        }

        $client = new StripeClient($this->stripeSecretKey);
        $baseFrontend = rtrim($this->frontendUrl, '/');

        $session = $client->checkout->sessions->create([
            'mode' => 'subscription',
            'customer_email' => $user->getEmail(),
            'client_reference_id' => $user->getId()->toRfc4122(),
            'line_items' => [[
                'price' => $priceId,
                'quantity' => 1,
            ]],
            'metadata' => [
                'user_id' => $user->getId()->toRfc4122(),
                'plan_code' => $plan->getCode()->value,
                'billing_interval' => $interval === 'yearly' ? 'yearly' : 'monthly',
                'expected_amount_cents' => (string) $plan->getExpectedAmountCents($interval),
                'expected_currency' => $plan->getCurrency(),
            ],
            'success_url' => $baseFrontend . '/billing/return?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $baseFrontend . '/billing/return?canceled=1',
        ]);

        return [
            'checkoutUrl' => (string) $session->url,
            'sessionId' => $session->id,
        ];
    }

    /**
     * Verifies webhook signature, enforces idempotency, and processes Stripe events safely.
     */
    public function handleWebhookPayload(string $rawPayload, string $signatureHeader): string
    {
        try {
            $event = Webhook::constructEvent($rawPayload, $signatureHeader, $this->stripeWebhookSecret);
        } catch (SignatureVerificationException|\UnexpectedValueException $e) {
            $this->auditLogger->log('STRIPE_WEBHOOK_INVALID_SIGNATURE', 'StripeWebhook', null, null, null, [], 'WARNING');
            throw new DomainException('Signature webhook Stripe invalide.', 'INVALID_STRIPE_SIGNATURE', 400);
        }

        return $this->processVerifiedEvent($event);
    }

    public function processVerifiedEvent(Event $event): string
    {
        $eventRepo = $this->entityManager->getRepository(StripeEvent::class);
        if ($eventRepo->findOneBy(['stripeEventId' => $event->id]) !== null) {
            return 'IGNORED_DUPLICATE';
        }

        return $this->entityManager->wrapInTransaction(function () use ($event): string {
            $status = match ($event->type) {
                'checkout.session.completed' => $this->handleCheckoutCompleted($event),
                'invoice.paid' => $this->handleInvoicePaid($event),
                'invoice.payment_failed' => $this->handleInvoiceFailed($event),
                'customer.subscription.deleted' => $this->handleSubscriptionDeleted($event),
                'charge.refunded' => $this->handleChargeRefunded($event),
                default => 'IGNORED_EVENT_TYPE',
            };

            $stripeEvent = new StripeEvent($event->id, $event->type, (int) $event->created, $status);
            $this->entityManager->persist($stripeEvent);

            return $status;
        });
    }

    private function handleCheckoutCompleted(Event $event): string
    {
        /** @var Session $session */
        $session = $event->data->object;

        if (($session->payment_status ?? null) !== 'paid') {
            return 'IGNORED_UNPAID';
        }

        $userId = (string) ($session->client_reference_id ?? $session->metadata['user_id'] ?? '');
        $planCodeRaw = (string) ($session->metadata['plan_code'] ?? '');
        $interval = (string) ($session->metadata['billing_interval'] ?? 'monthly');

        if (!Uuid::isValid($userId)) {
            throw new DomainException('Référence utilisateur invalide dans la session Stripe.', 'INVALID_USER_REF', 400);
        }

        $user = $this->userRepository->find(Uuid::fromString($userId));
        $tier = PlanTier::tryFrom($planCodeRaw);
        $plan = $tier !== null ? $this->planRepository->findByTier($tier) : null;

        if ($user === null || $plan === null) {
            throw new DomainException('Utilisateur ou plan introuvable pour ce paiement.', 'ENTITY_NOT_FOUND', 400);
        }

        $expectedAmount = $plan->getExpectedAmountCents($interval);
        $actualAmount = (int) ($session->amount_total ?? 0);
        $actualCurrency = strtoupper((string) ($session->currency ?? ''));

        if ($actualAmount !== $expectedAmount || $actualCurrency !== $plan->getCurrency()) {
            $this->auditLogger->log(
                'STRIPE_AMOUNT_OR_CURRENCY_MISMATCH',
                'StripeSession',
                $session->id,
                $user->getId(),
                metadata: ['expected' => $expectedAmount, 'actual' => $actualAmount, 'currency' => $actualCurrency],
                severity: 'CRITICAL'
            );
            throw new DomainException('Montant ou devise incohérent avec le forfait.', 'PAYMENT_MISMATCH', 400);
        }

        $subscription = $this->subscriptionRepository->findCurrentForUser($user) ?? new Subscription($user, $plan);
        $endsAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->modify($interval === 'yearly' ? '+1 year' : '+1 month');

        $subscription->activatePaidPlan(
            $plan,
            $interval,
            is_string($session->customer ?? null) ? $session->customer : null,
            is_string($session->subscription ?? null) ? $session->subscription : null,
            $endsAt
        );
        $this->entityManager->persist($subscription);

        $paymentIntentId = is_string($session->payment_intent ?? null)
            ? $session->payment_intent
            : 'sess_' . $session->id;

        if ($this->entityManager->getRepository(Payment::class)->findOneBy(['stripePaymentIntentId' => $paymentIntentId]) === null) {
            $payment = new Payment($user, $subscription, $paymentIntentId, $session->id, $actualAmount, $actualCurrency, 'PAID');
            $this->entityManager->persist($payment);
        }

        $this->auditLogger->log('SUBSCRIPTION_ACTIVATED', 'Subscription', $subscription->getId()->toRfc4122(), $user->getId(), metadata: ['plan' => $plan->getCode()->value]);

        return 'PROCESSED';
    }

    private function handleInvoicePaid(Event $event): string
    {
        $invoice = $event->data->object;
        $stripeSubId = is_string($invoice->subscription ?? null) ? $invoice->subscription : null;
        if ($stripeSubId === null) {
            return 'IGNORED';
        }

        $subscription = $this->subscriptionRepository->findByStripeSubscriptionId($stripeSubId);
        if ($subscription === null) {
            return 'IGNORED';
        }

        $endsAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->modify($subscription->getBillingInterval() === 'yearly' ? '+1 year' : '+1 month');

        $subscription->activatePaidPlan(
            $subscription->getPlan(),
            $subscription->getBillingInterval(),
            $subscription->getStripeCustomerId(),
            $stripeSubId,
            $endsAt
        );

        return 'PROCESSED';
    }

    private function handleInvoiceFailed(Event $event): string
    {
        $invoice = $event->data->object;
        $stripeSubId = is_string($invoice->subscription ?? null) ? $invoice->subscription : null;
        if ($stripeSubId === null) {
            return 'IGNORED';
        }

        $subscription = $this->subscriptionRepository->findByStripeSubscriptionId($stripeSubId);
        if ($subscription === null) {
            return 'IGNORED';
        }

        $graceEnd = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify('+5 days');
        $subscription->enterGracePeriod($graceEnd);

        return 'PROCESSED';
    }

    private function handleSubscriptionDeleted(Event $event): string
    {
        $subObj = $event->data->object;
        $stripeSubId = is_string($subObj->id ?? null) ? $subObj->id : null;
        if ($stripeSubId === null) {
            return 'IGNORED';
        }

        $subscription = $this->subscriptionRepository->findByStripeSubscriptionId($stripeSubId);
        $freePlan = $this->planRepository->findByTier(PlanTier::FREE);
        if ($subscription !== null && $freePlan !== null) {
            $subscription->downgradeToFree($freePlan);
        }

        return 'PROCESSED';
    }

    private function handleChargeRefunded(Event $event): string
    {
        $charge = $event->data->object;
        $paymentIntentId = is_string($charge->payment_intent ?? null) ? $charge->payment_intent : null;
        if ($paymentIntentId === null) {
            return 'IGNORED';
        }

        $payment = $this->entityManager->getRepository(Payment::class)->findOneBy(['stripePaymentIntentId' => $paymentIntentId]);
        if ($payment instanceof Payment) {
            $payment->markRefunded();
            $freePlan = $this->planRepository->findByTier(PlanTier::FREE);
            if ($payment->getSubscription() !== null && $freePlan !== null) {
                $payment->getSubscription()->downgradeToFree($freePlan);
            }
        }

        return 'PROCESSED';
    }
}
