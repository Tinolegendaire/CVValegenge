<?php

declare(strict_types=1);

namespace App\Modules\Billing\Presentation\Controller;

use App\Modules\Billing\Application\Service\StripeWebhookService;
use App\Modules\Billing\Application\Service\SubscriptionQuotaService;
use App\Modules\Billing\Domain\Entity\Payment;
use App\Modules\Billing\Domain\Entity\Plan;
use App\Modules\Billing\Infrastructure\Repository\PlanRepository;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Infrastructure\Repository\ResumeRepository;
use App\Modules\Shared\Domain\Enum\PlanTier;
use App\Modules\Shared\Domain\Exception\DomainException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1')]
final class BillingController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PlanRepository $planRepository,
        private readonly SubscriptionQuotaService $subscriptionQuotaService,
        private readonly StripeWebhookService $stripeWebhookService,
        private readonly ResumeRepository $resumeRepository,
        private readonly CacheItemPoolInterface $cachePlans,
        private readonly RateLimiterFactoryInterface $stripeWebhookLimiter,
    ) {
    }

    #[Route('/plans', name: 'api_v1_plans_list', methods: ['GET'])]
    public function listPlans(): JsonResponse
    {
        $item = $this->cachePlans->getItem('public_plans_v1');
        if ($item->isHit()) {
            /** @var list<array<string, mixed>> $cached */
            $cached = $item->get();

            return new JsonResponse(['items' => $cached]);
        }

        $plans = $this->planRepository->findAllActive();
        $data = array_map(static fn (Plan $p): array => [
            'id' => $p->getId()->toRfc4122(),
            'code' => $p->getCode()->value,
            'name' => $p->getName(),
            'priceMonthlyCents' => $p->getPriceMonthlyCents(),
            'priceYearlyCents' => $p->getPriceYearlyCents(),
            'currency' => $p->getCurrency(),
            'quotas' => $p->getQuotas(),
            'features' => $p->getFeatures(),
        ], $plans);

        $item->set($data);
        $item->expiresAfter(1800);
        $this->cachePlans->save($item);

        return new JsonResponse(['items' => $data]);
    }

    #[Route('/subscriptions/current', name: 'api_v1_subscription_current', methods: ['GET'])]
    public function currentSubscription(#[CurrentUser] User $user): JsonResponse
    {
        $plan = $this->subscriptionQuotaService->getActivePlan($user);
        $sub = $this->subscriptionQuotaService->getCurrentSubscription($user);
        $resumesCount = $this->resumeRepository->countByUser($user);

        return new JsonResponse([
            'planCode' => $plan->getCode()->value,
            'planName' => $plan->getName(),
            'status' => $sub?->getStatus()->value ?? 'ACTIVE',
            'billingInterval' => $sub?->getBillingInterval() ?? 'monthly',
            'startsAt' => $sub?->getStartsAt()->format(\DateTimeInterface::ATOM),
            'endsAt' => $sub?->getEndsAt()?->format(\DateTimeInterface::ATOM),
            'gracePeriodEndsAt' => $sub?->getGracePeriodEndsAt()?->format(\DateTimeInterface::ATOM),
            'cancelAtPeriodEnd' => $sub?->isCancelAtPeriodEnd() ?? false,
            'quotas' => $this->subscriptionQuotaService->getUsageSummary($user, $resumesCount),
            'features' => $plan->getFeatures(),
        ]);
    }

    #[Route('/subscriptions/cancel', name: 'api_v1_subscription_cancel', methods: ['POST'])]
    public function cancelSubscription(#[CurrentUser] User $user): JsonResponse
    {
        $sub = $this->subscriptionQuotaService->getCurrentSubscription($user);
        if ($sub === null || $sub->getPlan()->getCode() === PlanTier::FREE) {
            throw new DomainException('Aucun abonnement payant actif à résilier.', 'NO_PAID_SUBSCRIPTION', 400);
        }

        $sub->scheduleCancellation();
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => 'Résiliation programmée à la fin de la période en cours.',
            'endsAt' => $sub->getEndsAt()?->format(\DateTimeInterface::ATOM),
        ]);
    }

    #[Route('/payments/checkout', name: 'api_v1_payments_checkout', methods: ['POST'])]
    public function createCheckout(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $planCode = is_array($data) && is_string($data['planCode'] ?? null) ? strtoupper($data['planCode']) : '';
        $interval = is_array($data) && ($data['interval'] ?? null) === 'yearly' ? 'yearly' : 'monthly';

        $tier = PlanTier::tryFrom($planCode);
        if ($tier === null) {
            throw new DomainException('Forfait invalide.', 'INVALID_PLAN', 400);
        }

        $session = $this->stripeWebhookService->createCheckoutSession($user, $tier, $interval);

        return new JsonResponse($session, Response::HTTP_CREATED);
    }

    /**
     * Return page reads real DB status ONLY; never activates an account/subscription directly.
     */
    #[Route('/payments/checkout-status', name: 'api_v1_payments_checkout_status', methods: ['GET'])]
    public function checkoutStatus(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $sessionId = $request->query->get('session_id');
        $payment = is_string($sessionId) && $sessionId !== ''
            ? $this->entityManager->getRepository(Payment::class)->findOneBy([
                'user' => $user,
                'stripeSessionId' => $sessionId,
            ])
            : null;

        $plan = $this->subscriptionQuotaService->getActivePlan($user);

        return new JsonResponse([
            'confirmed' => $payment !== null && $payment->getStatus() === 'PAID',
            'activePlanCode' => $plan->getCode()->value,
            'activePlanName' => $plan->getName(),
        ]);
    }

    #[Route('/payments/history', name: 'api_v1_payments_history', methods: ['GET'])]
    public function paymentHistory(#[CurrentUser] User $user): JsonResponse
    {
        $payments = $this->entityManager->getRepository(Payment::class)->findBy(
            ['user' => $user],
            ['paidAt' => 'DESC']
        );

        return new JsonResponse([
            'items' => array_map(static fn (Payment $p): array => [
                'id' => $p->getId()->toRfc4122(),
                'amountCents' => $p->getAmountCents(),
                'currency' => $p->getCurrency(),
                'status' => $p->getStatus(),
                'paidAt' => $p->getPaidAt()->format(\DateTimeInterface::ATOM),
            ], $payments),
        ]);
    }

    #[Route('/webhooks/stripe', name: 'api_v1_webhooks_stripe', methods: ['POST'])]
    public function stripeWebhook(Request $request): JsonResponse
    {
        $limiter = $this->stripeWebhookLimiter->create($request->getClientIp() ?? 'stripe');
        if (!$limiter->consume(1)->isAccepted()) {
            return new JsonResponse(['error' => 'Rate limited'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $signature = $request->headers->get('Stripe-Signature', '');
        $status = $this->stripeWebhookService->handleWebhookPayload($request->getContent(), $signature);

        return new JsonResponse(['received' => true, 'status' => $status]);
    }
}
