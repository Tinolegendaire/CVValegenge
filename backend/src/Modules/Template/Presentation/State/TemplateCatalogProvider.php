<?php

declare(strict_types=1);

namespace App\Modules\Template\Presentation\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Modules\Template\Infrastructure\Repository\ResumeTemplateRepository;
use App\Modules\Template\Presentation\ApiResource\TemplateCatalogResource;

/**
 * @implements ProviderInterface<TemplateCatalogResource>
 */
final class TemplateCatalogProvider implements ProviderInterface
{
    public function __construct(
        private readonly ResumeTemplateRepository $templateRepository,
    ) {
    }

    /**
     * @return list<TemplateCatalogResource>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $items = [];
        foreach ($this->templateRepository->findAllActive() as $tpl) {
            $dto = new TemplateCatalogResource();
            $dto->id = $tpl->getId()->toRfc4122();
            $dto->code = $tpl->getCode();
            $dto->name = $tpl->getName();
            $dto->description = $tpl->getDescription();
            $dto->requiredTier = $tpl->getRequiredTier()->value;
            $dto->allowedColors = $tpl->getAllowedColors();
            $dto->allowedFonts = $tpl->getAllowedFonts();
            $items[] = $dto;
        }

        return $items;
    }
}
