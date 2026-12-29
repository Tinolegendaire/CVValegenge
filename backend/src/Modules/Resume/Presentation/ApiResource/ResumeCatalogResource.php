<?php

declare(strict_types=1);

namespace App\Modules\Resume\Presentation\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\Modules\Resume\Presentation\State\ResumeCatalogProvider;

#[ApiResource(
    shortName: 'ResumeCatalog',
    security: "is_granted('IS_AUTHENTICATED_FULLY')",
    operations: [
        new GetCollection(
            uriTemplate: '/catalog/resumes',
            provider: ResumeCatalogProvider::class,
        ),
    ],
    paginationEnabled: false,
)]
final class ResumeCatalogResource
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
    public string $title = '';
    public ?string $targetRole = null;
    public string $locale = 'fr';
    public string $templateCode = '';
    public int $currentVersion = 1;
}
