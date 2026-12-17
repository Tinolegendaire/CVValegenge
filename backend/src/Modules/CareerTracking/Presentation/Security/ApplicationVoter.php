<?php

declare(strict_types=1);

namespace App\Modules\CareerTracking\Presentation\Security;

use App\Modules\CareerTracking\Domain\Entity\Application;
use App\Modules\Identity\Domain\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Application>
 */
final class ApplicationVoter extends Voter
{
    public const MANAGE = 'APPLICATION_MANAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Application && $attribute === self::MANAGE;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $subject->getUser()->getId()->equals($user->getId());
    }
}
