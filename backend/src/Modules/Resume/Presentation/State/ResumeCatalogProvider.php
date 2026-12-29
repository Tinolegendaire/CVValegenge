<?php

declare(strict_types=1);

namespace App\Modules\Resume\Presentation\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Infrastructure\Repository\ResumeRepository;
use App\Modules\Resume\Presentation\ApiResource\ResumeCatalogResource;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProviderInterface<ResumeCatalogResource>
 */
final class ResumeCatalogProvider implements ProviderInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly ResumeRepository $resumeRepository,
    ) {
    }

    /**
     * @return list<ResumeCatalogResource>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return [];
        }

        $items = [];
        foreach ($this->resumeRepository->findAllByUser($user) as $resume) {
            $dto = new ResumeCatalogResource();
            $dto->id = $resume->getId()->toRfc4122();
            $dto->title = $resume->getTitle();
            $dto->targetRole = $resume->getTargetRole();
            $dto->locale = $resume->getLocale();
            $dto->templateCode = $resume->getTemplate()->getCode();
            $dto->currentVersion = $resume->getCurrentVersion();
            $items[] = $dto;
        }

        return $items;
    }
}
