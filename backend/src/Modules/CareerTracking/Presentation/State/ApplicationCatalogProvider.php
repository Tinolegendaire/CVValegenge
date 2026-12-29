<?php

declare(strict_types=1);

namespace App\Modules\CareerTracking\Presentation\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Modules\Billing\Application\Service\SubscriptionQuotaService;
use App\Modules\CareerTracking\Infrastructure\Repository\ApplicationRepository;
use App\Modules\CareerTracking\Presentation\ApiResource\ApplicationCatalogResource;
use App\Modules\Identity\Domain\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProviderInterface<ApplicationCatalogResource>
 */
final class ApplicationCatalogProvider implements ProviderInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly ApplicationRepository $applicationRepository,
        private readonly SubscriptionQuotaService $subscriptionQuotaService,
    ) {
    }

    /**
     * @return list<ApplicationCatalogResource>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return [];
        }

        $this->subscriptionQuotaService->assertFeatureAccess($user, 'application_tracking');

        $items = [];
        foreach ($this->applicationRepository->findAllByUser($user) as $app) {
            $dto = new ApplicationCatalogResource();
            $dto->id = $app->getId()->toRfc4122();
            $dto->companyName = $app->getCompany()->getName();
            $dto->jobTitle = $app->getJobTitle();
            $dto->status = $app->getStatus()->value;
            $dto->appliedAt = $app->getAppliedAt()?->format('Y-m-d');
            $items[] = $dto;
        }

        return $items;
    }
}
