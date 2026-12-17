<?php

declare(strict_types=1);

namespace App\Modules\Resume\Presentation\Security;

use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Resume\Domain\Entity\Resume;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Resume>
 */
final class ResumeVoter extends Voter
{
    public const VIEW = 'RESUME_VIEW';
    public const EDIT = 'RESUME_EDIT';
    public const DELETE = 'RESUME_DELETE';
    public const EXPORT = 'RESUME_EXPORT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Resume && in_array($attribute, [self::VIEW, self::EDIT, self::DELETE, self::EXPORT], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        return $subject->getUser()->getId()->equals($user->getId());
    }
}
