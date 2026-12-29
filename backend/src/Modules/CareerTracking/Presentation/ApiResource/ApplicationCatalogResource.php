<?php

declare(strict_types=1);

namespace App\Modules\CareerTracking\Presentation\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\Modules\CareerTracking\Presentation\State\ApplicationCatalogProvider;

#[ApiResource(
    shortName: 'ApplicationCatalog',
    security: "is_granted('IS_AUTHENTICATED_FULLY')",
    operations: [
        new GetCollection(
            uriTemplate: '/catalog/applications',
            provider: ApplicationCatalogProvider::class,
        ),
    ],
    paginationEnabled: false,
)]
final class ApplicationCatalogResource
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
    public string $companyName = '';
    public string $jobTitle = '';
    public string $status = 'APPLIED';
    public ?string $appliedAt = null;
}
