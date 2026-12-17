<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateProfileRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 80)]
    public string $firstName = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 80)]
    public string $lastName = '';

    #[Assert\Choice(choices: ['fr', 'en'])]
    public string $locale = 'fr';

    #[Assert\Length(max: 120)]
    public ?string $defaultTargetRole = null;

    public bool $aiConsent = false;
}
