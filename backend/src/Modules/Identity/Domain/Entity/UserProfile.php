<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'user_profiles')]
class UserProfile
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\OneToOne(inversedBy: 'profile', targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(name: 'first_name', length: 80)]
    private string $firstName;

    #[ORM\Column(name: 'last_name', length: 80)]
    private string $lastName;

    #[ORM\Column(length: 5)]
    private string $locale;

    #[ORM\Column(name: 'default_target_role', length: 120, nullable: true)]
    private ?string $defaultTargetRole = null;

    #[ORM\Column(name: 'consent_terms_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $consentTermsAt;

    #[ORM\Column(name: 'consent_ai_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $consentAiAt = null;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        User $user,
        string $firstName,
        string $lastName,
        string $locale = 'fr',
        bool $aiConsent = false,
    ) {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->firstName = trim($firstName);
        $this->lastName = trim($lastName);
        $this->locale = in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->consentTermsAt = $now;
        $this->consentAiAt = $aiConsent ? $now : null;
        $this->updatedAt = $now;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getDefaultTargetRole(): ?string
    {
        return $this->defaultTargetRole;
    }

    public function getConsentTermsAt(): \DateTimeImmutable
    {
        return $this->consentTermsAt;
    }

    public function getConsentAiAt(): ?\DateTimeImmutable
    {
        return $this->consentAiAt;
    }

    public function update(string $firstName, string $lastName, string $locale, ?string $defaultTargetRole, bool $aiConsent): void
    {
        $this->firstName = trim($firstName);
        $this->lastName = trim($lastName);
        $this->locale = in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
        $this->defaultTargetRole = $defaultTargetRole !== null ? trim($defaultTargetRole) : null;

        if ($aiConsent && $this->consentAiAt === null) {
            $this->consentAiAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        } elseif (!$aiConsent) {
            $this->consentAiAt = null;
        }

        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function anonymize(): void
    {
        $this->firstName = 'Utilisateur';
        $this->lastName = 'Supprimé';
        $this->defaultTargetRole = null;
        $this->consentAiAt = null;
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
