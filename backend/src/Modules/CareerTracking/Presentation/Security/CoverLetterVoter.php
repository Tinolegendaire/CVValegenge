<?php

declare(strict_types=1);

namespace App\Modules\CareerTracking\Presentation\Security;

use App\Modules\CareerTracking\Domain\Entity\CoverLetter;
use App\Modules\Identity\Domain\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, CoverLetter>
 */
final class CoverLetterVoter extends Voter
{
    public const MANAGE = 'COVER_LETTER_MANAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof CoverLetter && $attribute === self::MANAGE;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $subject->getUser()->getId()->equals($user->getId());
    }
}
