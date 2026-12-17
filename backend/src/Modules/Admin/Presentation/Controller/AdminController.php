<?php

declare(strict_types=1);

namespace App\Modules\Admin\Presentation\Controller;

use App\Modules\Billing\Domain\Entity\Payment;
use App\Modules\Billing\Domain\Entity\Plan;
use App\Modules\Billing\Domain\Entity\Subscription;
use App\Modules\Billing\Infrastructure\Repository\PlanRepository;
use App\Modules\Billing\Infrastructure\Repository\SubscriptionRepository;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Identity\Domain\Enum\AccountStatus;
use App\Modules\Identity\Infrastructure\Repository\RefreshTokenRepository;
use App\Modules\Identity\Infrastructure\Repository\UserRepository;
use App\Modules\JobAnalysis\Domain\Entity\JobAnalysis;
use App\Modules\JobAnalysis\Domain\Entity\Keyword;
use App\Modules\JobAnalysis\Infrastructure\Repository\KeywordRepository;
use App\Modules\Resume\Domain\Entity\Resume;
use App\Modules\Shared\Domain\Entity\AuditLog;
use App\Modules\Shared\Domain\Enum\PlanTier;
use App\Modules\Shared\Domain\Exception\DomainException;
use App\Modules\Shared\Domain\Exception\UnauthorizedActionException;
use App\Modules\Shared\Domain\Service\AuditLoggerInterface;
use App\Modules\Template\Domain\Entity\ResumeTemplate;
use App\Modules\Template\Infrastructure\Repository\ResumeTemplateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly RefreshTokenRepository $refreshTokenRepository,
        private readonly PlanRepository $planRepository,
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly ResumeTemplateRepository $templateRepository,
        private readonly KeywordRepository $keywordRepository,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly CacheItemPoolInterface $cacheTemplates,
        private readonly CacheItemPoolInterface $cachePlans,
    ) {
    }

    #[Route('/stats', name: 'api_v1_admin_stats', methods: ['GET'])]
    public function stats(#[CurrentUser] User $admin): JsonResponse
    {
        $this->assertPermission($admin, 'admin.billing.read');

        $totalUsers = (int) $this->entityManager->createQuery('SELECT COUNT(u.id) FROM App\Modules\Identity\Domain\Entity\User u')->getSingleScalarResult();
        $activeUsers = (int) $this->entityManager->createQuery('SELECT COUNT(u.id) FROM App\Modules\Identity\Domain\Entity\User u WHERE u.status = :st')
            ->setParameter('st', AccountStatus::ACTIVE)->getSingleScalarResult();
        $totalResumes = (int) $this->entityManager->createQuery('SELECT COUNT(r.id) FROM App\Modules\Resume\Domain\Entity\Resume r')->getSingleScalarResult();
        $totalAnalyses = (int) $this->entityManager->createQuery('SELECT COUNT(a.id) FROM App\Modules\JobAnalysis\Domain\Entity\JobAnalysis a')->getSingleScalarResult();
        $totalRevenueCents = (int) $this->entityManager->createQuery("SELECT COALESCE(SUM(p.amountCents), 0) FROM App\Modules\Billing\Domain\Entity\Payment p WHERE p.status = 'PAID'")->getSingleScalarResult();

        return new JsonResponse([
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'totalResumes' => $totalResumes,
            'totalAnalyses' => $totalAnalyses,
            'totalRevenueCents' => $totalRevenueCents,
        ]);
    }

    #[Route('/users', name: 'api_v1_admin_users_list', methods: ['GET'])]
    public function listUsers(#[CurrentUser] User $admin, Request $request): JsonResponse
    {
        $this->assertPermission($admin, 'admin.users.read');

        $query = $request->query->get('q');
        $users = $this->userRepository->searchForAdmin(is_string($query) ? $query : null, 50, 0);

        $this->auditLogger->log(
            'ADMIN_USERS_CONSULTED',
            'UserList',
            null,
            $admin->getId(),
            metadata: ['query_used' => is_string($query) && $query !== '']
        );

        return new JsonResponse([
            'items' => array_map(function (User $u): array {
                $sub = $this->subscriptionRepository->findCurrentForUser($u);

                return [
                    'id' => $u->getId()->toRfc4122(),
                    'email' => $u->getEmail(),
                    'fullName' => trim(($u->getProfile()?->getFirstName() ?? '') . ' ' . ($u->getProfile()?->getLastName() ?? '')),
                    'status' => $u->getStatus()->value,
                    'roles' => $u->getRoles(),
                    'planCode' => $sub?->getPlan()->getCode()->value ?? 'FREE',
                    'createdAt' => $u->getCreatedAt()->format(\DateTimeInterface::ATOM),
                ];
            }, $users),
        ]);
    }

    #[Route('/users/{userId}/suspend', name: 'api_v1_admin_user_suspend', methods: ['POST'])]
    public function suspendUser(#[CurrentUser] User $admin, string $userId, Request $request): JsonResponse
    {
        $this->assertPermission($admin, 'admin.users.suspend');
        $target = $this->findUserOrFail($userId);

        if ($target->getId()->equals($admin->getId())) {
            throw new DomainException('Vous ne pouvez pas suspendre votre propre compte.', 'SELF_SUSPEND_FORBIDDEN', 400);
        }

        $data = json_decode($request->getContent(), true);
        $reason = is_array($data) && is_string($data['reason'] ?? null) && trim($data['reason']) !== ''
            ? trim($data['reason'])
            : 'Décision administrative';

        $target->suspend($reason);
        $this->refreshTokenRepository->revokeAllForUser($target);
        $this->entityManager->flush();

        $this->auditLogger->log('ADMIN_USER_SUSPENDED', 'User', $target->getId()->toRfc4122(), $admin->getId(), $target->getId(), ['reason_length' => mb_strlen($reason)], 'WARNING');

        return new JsonResponse(['status' => $target->getStatus()->value]);
    }

    #[Route('/users/{userId}/reactivate', name: 'api_v1_admin_user_reactivate', methods: ['POST'])]
    public function reactivateUser(#[CurrentUser] User $admin, string $userId): JsonResponse
    {
        $this->assertPermission($admin, 'admin.users.suspend');
        $target = $this->findUserOrFail($userId);

        $target->activate();
        $this->entityManager->flush();

        $this->auditLogger->log('ADMIN_USER_REACTIVATED', 'User', $target->getId()->toRfc4122(), $admin->getId(), $target->getId());

        return new JsonResponse(['status' => $target->getStatus()->value]);
    }

    #[Route('/subscriptions', name: 'api_v1_admin_subscriptions', methods: ['GET'])]
    public function listSubscriptions(#[CurrentUser] User $admin): JsonResponse
    {
        $this->assertPermission($admin, 'admin.billing.read');
        $subs = $this->entityManager->getRepository(Subscription::class)->findBy([], ['updatedAt' => 'DESC'], 50);

        return new JsonResponse([
            'items' => array_map(static fn (Subscription $s): array => [
                'id' => $s->getId()->toRfc4122(),
                'userEmail' => $s->getUser()->getEmail(),
                'planCode' => $s->getPlan()->getCode()->value,
                'status' => $s->getStatus()->value,
                'billingInterval' => $s->getBillingInterval(),
                'endsAt' => $s->getEndsAt()?->format(\DateTimeInterface::ATOM),
            ], $subs),
        ]);
    }

    #[Route('/payments', name: 'api_v1_admin_payments', methods: ['GET'])]
    public function listPayments(#[CurrentUser] User $admin): JsonResponse
    {
        $this->assertPermission($admin, 'admin.billing.read');
        $payments = $this->entityManager->getRepository(Payment::class)->findBy([], ['paidAt' => 'DESC'], 50);

        return new JsonResponse([
            'items' => array_map(static fn (Payment $p): array => [
                'id' => $p->getId()->toRfc4122(),
                'userEmail' => $p->getUser()?->getEmail() ?? 'Compte anonymisé',
                'amountCents' => $p->getAmountCents(),
                'currency' => $p->getCurrency(),
                'status' => $p->getStatus(),
                'paidAt' => $p->getPaidAt()->format(\DateTimeInterface::ATOM),
            ], $payments),
        ]);
    }

    #[Route('/plans/{code}', name: 'api_v1_admin_plan_update', methods: ['PUT'])]
    public function updatePlan(#[CurrentUser] User $admin, string $code, Request $request): JsonResponse
    {
        $this->assertPermission($admin, 'admin.plans.manage');

        $tier = PlanTier::tryFrom(strtoupper($code));
        $plan = $tier !== null ? $this->planRepository->findByTier($tier) : null;
        if ($plan === null) {
            throw new DomainException('Plan introuvable.', 'PLAN_NOT_FOUND', 404);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            throw new DomainException('JSON invalide.', 'INVALID_JSON', 400);
        }

        /** @var array<string, int> $quotas */
        $quotas = is_array($data['quotas'] ?? null) ? array_map('intval', $data['quotas']) : $plan->getQuotas();
        /** @var array<string, bool> $features */
        $features = is_array($data['features'] ?? null) ? array_map('boolval', $data['features']) : $plan->getFeatures();

        $plan->updateConfiguration(
            is_string($data['name'] ?? null) ? $data['name'] : $plan->getName(),
            is_int($data['priceMonthlyCents'] ?? null) ? $data['priceMonthlyCents'] : $plan->getPriceMonthlyCents(),
            is_int($data['priceYearlyCents'] ?? null) ? $data['priceYearlyCents'] : $plan->getPriceYearlyCents(),
            $quotas,
            $features,
            is_string($data['stripePriceIdMonthly'] ?? null) ? $data['stripePriceIdMonthly'] : $plan->getStripePriceIdMonthly(),
            is_string($data['stripePriceIdYearly'] ?? null) ? $data['stripePriceIdYearly'] : $plan->getStripePriceIdYearly(),
            is_bool($data['isActive'] ?? null) ? $data['isActive'] : $plan->isActive(),
        );

        $this->entityManager->flush();
        $this->cachePlans->deleteItem('public_plans_v1');

        $this->auditLogger->log('ADMIN_PLAN_UPDATED', 'Plan', $plan->getCode()->value, $admin->getId());

        return new JsonResponse(['message' => 'Configuration du plan mise à jour.']);
    }

    #[Route('/templates', name: 'api_v1_admin_templates_list', methods: ['GET'])]
    public function listTemplates(#[CurrentUser] User $admin): JsonResponse
    {
        $this->assertPermission($admin, 'admin.templates.manage');
        $templates = $this->templateRepository->findAll();

        return new JsonResponse([
            'items' => array_map(static fn (ResumeTemplate $t): array => [
                'id' => $t->getId()->toRfc4122(),
                'code' => $t->getCode(),
                'name' => $t->getName(),
                'description' => $t->getDescription(),
                'requiredTier' => $t->getRequiredTier()->value,
                'isActive' => $t->isActive(),
            ], $templates),
        ]);
    }

    #[Route('/templates/{id}', name: 'api_v1_admin_template_update', methods: ['PATCH'])]
    public function updateTemplate(#[CurrentUser] User $admin, string $id, Request $request): JsonResponse
    {
        $this->assertPermission($admin, 'admin.templates.manage');

        if (!Uuid::isValid($id)) {
            throw new DomainException('Identifiant invalide.', 'INVALID_UUID', 400);
        }
        $template = $this->templateRepository->find(Uuid::fromString($id));
        if ($template === null) {
            throw new DomainException('Modèle introuvable.', 'TEMPLATE_NOT_FOUND', 404);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            throw new DomainException('JSON invalide.', 'INVALID_JSON', 400);
        }

        $tier = is_string($data['requiredTier'] ?? null)
            ? (PlanTier::tryFrom($data['requiredTier']) ?? $template->getRequiredTier())
            : $template->getRequiredTier();

        $template->updateDetails(
            is_string($data['name'] ?? null) ? $data['name'] : $template->getName(),
            is_string($data['description'] ?? null) ? $data['description'] : $template->getDescription(),
            $tier,
            is_bool($data['isActive'] ?? null) ? $data['isActive'] : $template->isActive(),
        );

        $this->entityManager->flush();
        $this->cacheTemplates->deleteItem('public_templates_v1');

        $this->auditLogger->log('ADMIN_TEMPLATE_UPDATED', 'ResumeTemplate', $template->getCode(), $admin->getId());

        return new JsonResponse(['message' => 'Modèle mis à jour.']);
    }

    #[Route('/keywords', name: 'api_v1_admin_keywords_list', methods: ['GET'])]
    public function listKeywords(#[CurrentUser] User $admin): JsonResponse
    {
        $this->assertPermission($admin, 'admin.keywords.manage');

        return new JsonResponse([
            'items' => array_map(static fn (Keyword $k): array => [
                'id' => $k->getId()->toRfc4122(),
                'canonicalName' => $k->getCanonicalName(),
                'category' => $k->getCategory(),
                'aliases' => $k->getAliases(),
                'isActive' => $k->isActive(),
            ], $this->keywordRepository->findAll()),
        ]);
    }

    #[Route('/keywords', name: 'api_v1_admin_keywords_create', methods: ['POST'])]
    public function createKeyword(#[CurrentUser] User $admin, Request $request): JsonResponse
    {
        $this->assertPermission($admin, 'admin.keywords.manage');
        $data = json_decode($request->getContent(), true);
        $name = is_array($data) && is_string($data['canonicalName'] ?? null) ? trim($data['canonicalName']) : '';
        $cat = is_array($data) && is_string($data['category'] ?? null) ? $data['category'] : 'HARD_SKILL';
        $aliases = is_array($data) && is_array($data['aliases'] ?? null) ? array_values(array_map('strval', $data['aliases'])) : [];

        if ($name === '') {
            throw new DomainException('Le nom canonique est requis.', 'INVALID_KEYWORD', 400);
        }

        $keyword = new Keyword($name, $cat, $aliases);
        $this->entityManager->persist($keyword);
        $this->entityManager->flush();

        $this->auditLogger->log('ADMIN_KEYWORD_CREATED', 'Keyword', $keyword->getId()->toRfc4122(), $admin->getId());

        return new JsonResponse([
            'id' => $keyword->getId()->toRfc4122(),
            'canonicalName' => $keyword->getCanonicalName(),
            'category' => $keyword->getCategory(),
            'aliases' => $keyword->getAliases(),
            'isActive' => $keyword->isActive(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/audit-logs', name: 'api_v1_admin_audit_logs', methods: ['GET'])]
    public function listAuditLogs(#[CurrentUser] User $admin): JsonResponse
    {
        $this->assertPermission($admin, 'admin.audit.read');
        $logs = $this->entityManager->getRepository(AuditLog::class)->findBy([], ['createdAt' => 'DESC'], 100);

        return new JsonResponse([
            'items' => array_map(static fn (AuditLog $l): array => [
                'id' => $l->getId()->toRfc4122(),
                'actorUserId' => $l->getActorUserId()?->toRfc4122(),
                'targetUserId' => $l->getTargetUserId()?->toRfc4122(),
                'action' => $l->getAction(),
                'resourceType' => $l->getResourceType(),
                'resourceId' => $l->getResourceId(),
                'severity' => $l->getSeverity(),
                'metadata' => $l->getMetadata(),
                'createdAt' => $l->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ], $logs),
        ]);
    }

    private function assertPermission(User $admin, string $permissionCode): void
    {
        if (!$admin->hasPermission($permissionCode)) {
            throw new UnauthorizedActionException(sprintf('Permission requise : %s', $permissionCode));
        }
    }

    private function findUserOrFail(string $userId): User
    {
        if (!Uuid::isValid($userId)) {
            throw new DomainException('Identifiant utilisateur invalide.', 'INVALID_UUID', 400);
        }

        $user = $this->userRepository->find(Uuid::fromString($userId));
        if ($user === null) {
            throw new DomainException('Utilisateur introuvable.', 'USER_NOT_FOUND', 404);
        }

        return $user;
    }
}
