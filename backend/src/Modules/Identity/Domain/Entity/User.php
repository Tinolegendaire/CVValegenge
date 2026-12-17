<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Entity;

use App\Modules\Identity\Domain\Enum\AccountStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_user_email', columns: ['email'])]
#[ORM\Index(name: 'idx_user_status', columns: ['status'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(name: 'password_hash', length: 255)]
    private string $passwordHash;

    #[ORM\Column(type: Types::STRING, length: 30, enumType: AccountStatus::class)]
    private AccountStatus $status;

    #[ORM\Column(name: 'email_verification_token_hash', length: 64, nullable: true)]
    private ?string $emailVerificationTokenHash = null;

    #[ORM\Column(name: 'email_verification_expires_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $emailVerificationExpiresAt = null;

    #[ORM\Column(name: 'email_verified_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $emailVerifiedAt = null;

    #[ORM\Column(name: 'password_reset_token_hash', length: 64, nullable: true)]
    private ?string $passwordResetTokenHash = null;

    #[ORM\Column(name: 'password_reset_expires_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $passwordResetExpiresAt = null;

    #[ORM\Column(name: 'suspension_reason', length: 255, nullable: true)]
    private ?string $suspensionReason = null;

    #[ORM\Column(name: 'deleted_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: UserProfile::class, cascade: ['persist', 'remove'])]
    private ?UserProfile $profile = null;

    /** @var Collection<int, Role> */
    #[ORM\ManyToMany(targetEntity: Role::class)]
    #[ORM\JoinTable(name: 'user_roles')]
    private Collection $userRoles;

    public function __construct(string $email, string $passwordHash = '')
    {
        $this->id = Uuid::v7();
        $this->email = mb_strtolower(trim($email));
        $this->passwordHash = $passwordHash;
        $this->status = AccountStatus::PENDING_VERIFICATION;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->updatedAt = $this->createdAt;
        $this->userRoles = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function setPasswordHash(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
        $this->touch();
    }

    public function getStatus(): AccountStatus
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::ACTIVE;
    }

    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];
        foreach ($this->userRoles as $role) {
            $roles[] = $role->getCode();
        }

        return array_values(array_unique($roles));
    }

    public function addRole(Role $role): void
    {
        if (!$this->userRoles->contains($role)) {
            $this->userRoles->add($role);
        }
    }

    public function hasPermission(string $permissionCode): bool
    {
        foreach ($this->userRoles as $role) {
            if ($role->getCode() === 'ROLE_SUPER_ADMIN' || $role->hasPermission($permissionCode)) {
                return true;
            }
        }

        return false;
    }

    public function issueEmailVerificationToken(string $tokenHash, \DateTimeImmutable $expiresAt): void
    {
        $this->emailVerificationTokenHash = $tokenHash;
        $this->emailVerificationExpiresAt = $expiresAt;
        $this->touch();
    }

    public function verifyEmail(): void
    {
        $this->emailVerifiedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->emailVerificationTokenHash = null;
        $this->emailVerificationExpiresAt = null;
        if ($this->status === AccountStatus::PENDING_VERIFICATION) {
            $this->status = AccountStatus::ACTIVE;
        }
        $this->touch();
    }

    public function isEmailVerificationTokenValid(string $tokenHash): bool
    {
        if ($this->emailVerificationTokenHash === null || $this->emailVerificationExpiresAt === null) {
            return false;
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return hash_equals($this->emailVerificationTokenHash, $tokenHash)
            && $this->emailVerificationExpiresAt > $now;
    }

    public function issuePasswordResetToken(string $tokenHash, \DateTimeImmutable $expiresAt): void
    {
        $this->passwordResetTokenHash = $tokenHash;
        $this->passwordResetExpiresAt = $expiresAt;
        $this->touch();
    }

    public function isPasswordResetTokenValid(string $tokenHash): bool
    {
        if ($this->passwordResetTokenHash === null || $this->passwordResetExpiresAt === null) {
            return false;
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return hash_equals($this->passwordResetTokenHash, $tokenHash)
            && $this->passwordResetExpiresAt > $now;
    }

    public function clearPasswordResetToken(): void
    {
        $this->passwordResetTokenHash = null;
        $this->passwordResetExpiresAt = null;
        $this->touch();
    }

    public function activate(): void
    {
        $this->status = AccountStatus::ACTIVE;
        $this->suspensionReason = null;
        if ($this->emailVerifiedAt === null) {
            $this->emailVerifiedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        }
        $this->touch();
    }

    public function suspend(string $reason): void
    {
        $this->status = AccountStatus::SUSPENDED;
        $this->suspensionReason = mb_substr($reason, 0, 255);
        $this->touch();
    }

    public function markDeleted(): void
    {
        $this->status = AccountStatus::DELETED;
        $this->deletedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->email = sprintf('deleted_%s@anonymized.local', $this->id->toRfc4122());
        $this->passwordHash = '';
        $this->emailVerificationTokenHash = null;
        $this->passwordResetTokenHash = null;
        $this->touch();
    }

    public function getEmailVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function getSuspensionReason(): ?string
    {
        return $this->suspensionReason;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getProfile(): ?UserProfile
    {
        return $this->profile;
    }

    public function setProfile(UserProfile $profile): void
    {
        $this->profile = $profile;
    }

    public function eraseCredentials(): void
    {
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
