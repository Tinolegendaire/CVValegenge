<?php

declare(strict_types=1);

namespace App\Modules\Template\Presentation\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\Modules\Template\Presentation\State\TemplateCatalogProvider;

#[ApiResource(
    shortName: 'TemplateCatalog',
    operations: [
        new GetCollection(
            uriTemplate: '/catalog/templates',
            provider: TemplateCatalogProvider::class,
        ),
    ],
    paginationEnabled: false,
)]
final class TemplateCatalogResource
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
    public string $code = '';
    public string $name = '';
    public string $description = '';
    public string $requiredTier = 'FREE';
    /** @var list<string> */
    public array $allowedColors = [];
    /** @var list<string> */
    public array $allowedFonts = [];
}
