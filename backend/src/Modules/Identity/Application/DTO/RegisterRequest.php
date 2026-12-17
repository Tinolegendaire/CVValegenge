<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class RegisterRequest
{
    #[Assert\NotBlank(message: 'L\'adresse e-mail est requise.')]
    #[Assert\Email(message: 'Adresse e-mail invalide.')]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[Assert\NotBlank(message: 'Le mot de passe est requis.')]
    #[Assert\Length(min: 12, max: 128, minMessage: 'Le mot de passe doit contenir au moins 12 caractères.')]
    #[Assert\Regex(
        pattern: '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).+$/',
        message: 'Le mot de passe doit contenir une majuscule, une minuscule, un chiffre et un caractère spécial.'
    )]
    public string $password = '';

    #[Assert\NotBlank(message: 'Le prénom est requis.')]
    #[Assert\Length(min: 2, max: 80)]
    public string $firstName = '';

    #[Assert\NotBlank(message: 'Le nom est requis.')]
    #[Assert\Length(min: 2, max: 80)]
    public string $lastName = '';

    #[Assert\Choice(choices: ['fr', 'en'])]
    public string $locale = 'fr';

    #[Assert\IsTrue(message: 'Vous devez accepter les conditions d\'utilisation et la politique de confidentialité.')]
    public bool $acceptTerms = false;

    public bool $aiConsent = false;
}
