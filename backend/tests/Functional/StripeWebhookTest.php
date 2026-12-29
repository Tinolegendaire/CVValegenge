<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Modules\Billing\Application\Service\StripeWebhookService;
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
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Stripe\Event;
use Symfony\Component\Uid\Uuid;

final class StripeWebhookTest extends TestCase
{
    public function testRejectsInvalidStripeWebhookSignature(): void
    {
        $service = new StripeWebhookService(
            $this->createMock(EntityManagerInterface::class),
            $this->createMock(UserRepository::class),
            $this->createMock(PlanRepository::class),
            $this->createMock(SubscriptionRepository::class),
            $this->createMock(AuditLoggerInterface::class),
            'sk_test_fake',
            'whsec_test_secret',
            'http://localhost:3000'
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Signature webhook Stripe invalide.');

        $service->handleWebhookPayload('{"id":"evt_1"}', 't=12345,v1=invalid_hmac');
    }

    public function testRejectsDuplicateEventForIdempotency(): void
    {
        $eventRepo = $this->createMock(EntityRepository::class);
        $eventRepo->method('findOneBy')->willReturn(
            new StripeEvent('evt_duplicate_123', 'checkout.session.completed', time(), 'PROCESSED')
        );

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->with(StripeEvent::class)->willReturn($eventRepo);

        $service = new StripeWebhookService(
            $em,
            $this->createMock(UserRepository::class),
            $this->createMock(PlanRepository::class),
            $this->createMock(SubscriptionRepository::class),
            $this->createMock(AuditLoggerInterface::class),
            'sk_test_fake',
            'whsec_test_secret',
            'http://localhost:3000'
        );

        $event = Event::constructFrom(['id' => 'evt_duplicate_123', 'type' => 'checkout.session.completed', 'created' => time()]);
        $result = $service->processVerifiedEvent($event);

        self::assertSame('IGNORED_DUPLICATE', $result);
    }

    public function testRejectsCheckoutAmountMismatch(): void
    {
        $user = new User('buyer@example.com', 'hash');
        $proPlan = new Plan(PlanTier::PRO, 'Pro', 1400, 13400, ['RESUMES' => 5], ['ai_assistant' => true], currency: 'EUR');

        $eventRepo = $this->createMock(EntityRepository::class);
        $eventRepo->method('findOneBy')->willReturn(null);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($eventRepo);
        $em->method('wrapInTransaction')->willReturnCallback(static fn (callable $fn) => $fn($em));

        $userRepo = $this->createMock(UserRepository::class);
        $userRepo->method('find')->willReturn($user);

        $planRepo = $this->createMock(PlanRepository::class);
        $planRepo->method('findByTier')->with(PlanTier::PRO)->willReturn($proPlan);

        $service = new StripeWebhookService(
            $em,
            $userRepo,
            $planRepo,
            $this->createMock(SubscriptionRepository::class),
            $this->createMock(AuditLoggerInterface::class),
            'sk_test_fake',
            'whsec_test_secret',
            'http://localhost:3000'
        );

        $event = Event::constructFrom([
            'id' => 'evt_mismatch_1',
            'type' => 'checkout.session.completed',
            'created' => time(),
            'data' => [
                'object' => [
                    'id' => 'cs_test_1',
                    'payment_status' => 'paid',
                    'client_reference_id' => $user->getId()->toRfc4122(),
                    'amount_total' => 100, // Manipulated amount (1 EUR instead of 14 EUR)
                    'currency' => 'eur',
                    'metadata' => [
                        'user_id' => $user->getId()->toRfc4122(),
                        'plan_code' => 'PRO',
                        'billing_interval' => 'monthly',
                    ],
                ],
            ],
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Montant ou devise incohérent avec le forfait.');

        $service->processVerifiedEvent($event);
    }

    public function testActivatesSubscriptionOnValidCheckoutAndDowngradesOnRefund(): void
    {
        $user = new User('buyer@example.com', 'hash');
        $freePlan = new Plan(PlanTier::FREE, 'Gratuit', 0, 0, ['RESUMES' => 1], [], currency: 'EUR');
        $proPlan = new Plan(PlanTier::PRO, 'Pro', 1400, 13400, ['RESUMES' => 5], ['ai_assistant' => true], currency: 'EUR');
        $subscription = new Subscription($user, $freePlan);
        $payment = new Payment($user, $subscription, 'pi_valid_1', 'cs_valid_1', 1400, 'EUR', 'PAID');

        $eventRepo = $this->createMock(EntityRepository::class);
        $eventRepo->method('findOneBy')->willReturn(null);

        $paymentRepo = $this->createMock(EntityRepository::class);
        $paymentRepo->method('findOneBy')->willReturnCallback(
            static fn (array $criteria) => ($criteria['stripePaymentIntentId'] ?? '') === 'pi_valid_1' ? $payment : null
        );

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturnCallback(
            static fn (string $cls) => $cls === Payment::class ? $paymentRepo : $eventRepo
        );
        $em->method('wrapInTransaction')->willReturnCallback(static fn (callable $fn) => $fn($em));

        $userRepo = $this->createMock(UserRepository::class);
        $userRepo->method('find')->with($this->isInstanceOf(Uuid::class))->willReturn($user);

        $planRepo = $this->createMock(PlanRepository::class);
        $planRepo->method('findByTier')->willReturnMap([
            [PlanTier::PRO, $proPlan],
            [PlanTier::FREE, $freePlan],
        ]);

        $subRepo = $this->createMock(SubscriptionRepository::class);
        $subRepo->method('findCurrentForUser')->willReturn($subscription);

        $service = new StripeWebhookService(
            $em,
            $userRepo,
            $planRepo,
            $subRepo,
            $this->createMock(AuditLoggerInterface::class),
            'sk_test_fake',
            'whsec_test_secret',
            'http://localhost:3000'
        );

        $refundEvent = Event::constructFrom([
            'id' => 'evt_refund_1',
            'type' => 'charge.refunded',
            'created' => time(),
            'data' => [
                'object' => [
                    'payment_intent' => 'pi_valid_1',
                ],
            ],
        ]);

        $subscription->activatePaidPlan($proPlan, 'monthly', 'cus_1', 'sub_1', new \DateTimeImmutable('+1 month'));
        self::assertSame(PlanTier::PRO, $subscription->getPlan()->getCode());

        $result = $service->processVerifiedEvent($refundEvent);
        self::assertSame('PROCESSED', $result);
        self::assertSame('REFUNDED', $payment->getStatus());
        self::assertSame(PlanTier::FREE, $subscription->getPlan()->getCode());
    }
}
