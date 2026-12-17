<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class ChangePasswordRequest
{
    #[Assert\NotBlank]
    public string $currentPassword = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 12, max: 128)]
    #[Assert\Regex(
        pattern: '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).+$/',
        message: 'Le nouveau mot de passe doit contenir une majuscule, une minuscule, un chiffre et un caractère spécial.'
    )]
    public string $newPassword = '';
}
