<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Security;

use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Identity\Infrastructure\Repository\UserRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Uid\Uuid;

final class JwtAccessTokenAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly JwtTokenManager $jwtTokenManager,
        private readonly UserRepository $userRepository,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        $authHeader = $request->headers->get('Authorization');

        return is_string($authHeader) && str_starts_with($authHeader, 'Bearer ');
    }

    public function authenticate(Request $request): Passport
    {
        $authHeader = (string) $request->headers->get('Authorization');
        $rawToken = trim(substr($authHeader, 7));

        $claims = $this->jwtTokenManager->parseAndValidate($rawToken);
        if ($claims === null) {
            throw new CustomUserMessageAuthenticationException('Jeton d\'accès invalide ou expiré.');
        }

        $userId = $claims['userId'];

        return new SelfValidatingPassport(
            new UserBadge($userId, function (string $identifier): User {
                if (!Uuid::isValid($identifier)) {
                    throw new CustomUserMessageAuthenticationException('Jeton invalide.');
                }

                $user = $this->userRepository->find(Uuid::fromString($identifier));
                if (!$user instanceof User || !$user->isActive()) {
                    throw new CustomUserMessageAuthenticationException('Session inactive ou compte suspendu.');
                }

                return $user;
            })
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse([
            'type' => 'https://profilats.app/errors/unauthorized',
            'title' => 'UNAUTHORIZED',
            'status' => Response::HTTP_UNAUTHORIZED,
            'detail' => $exception->getMessageKey(),
        ], Response::HTTP_UNAUTHORIZED);
    }
}
