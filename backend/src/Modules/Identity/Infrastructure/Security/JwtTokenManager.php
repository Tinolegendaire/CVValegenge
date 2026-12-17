<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Security;

use App\Modules\Identity\Domain\Entity\User;
use Lcobucci\Clock\SystemClock;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Plain;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\PermittedFor;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Constraint\StrictValidAt;

final class JwtTokenManager
{
    private const ISSUER = 'profilats-api';
    private const AUDIENCE = 'profilats-spa';

    private ?Configuration $configuration = null;

    public function __construct(
        private readonly string $jwtPrivateKeyPath,
        private readonly string $jwtPublicKeyPath,
        private readonly string $jwtPassphrase,
        private readonly int $jwtAccessTtlSeconds,
    ) {
    }

    public function createAccessToken(User $user): string
    {
        $config = $this->getConfiguration();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $ttl = min(900, max(60, $this->jwtAccessTtlSeconds));
        $expiresAt = $now->modify(sprintf('+%d seconds', $ttl));

        $token = $config->builder()
            ->issuedBy(self::ISSUER)
            ->permittedFor(self::AUDIENCE)
            ->identifiedBy(bin2hex(random_bytes(16)))
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($expiresAt)
            ->relatedTo($user->getId()->toRfc4122())
            ->withClaim('roles', $user->getRoles())
            ->getToken($config->signer(), $config->signingKey());

        return $token->toString();
    }

    /**
     * @return array{userId: string, roles: list<string>}|null
     */
    public function parseAndValidate(string $jwt): ?array
    {
        if (trim($jwt) === '') {
            return null;
        }

        try {
            $config = $this->getConfiguration();
            $token = $config->parser()->parse($jwt);

            if (!$token instanceof Plain) {
                return null;
            }

            $constraints = [
                new IssuedBy(self::ISSUER),
                new PermittedFor(self::AUDIENCE),
                new SignedWith($config->signer(), $config->verificationKey()),
                new StrictValidAt(new SystemClock(new \DateTimeZone('UTC'))),
            ];

            if (!$config->validator()->validate($token, ...$constraints)) {
                return null;
            }

            $sub = $token->claims()->get('sub');
            if (!is_string($sub) || $sub === '') {
                return null;
            }

            /** @var list<string> $roles */
            $roles = $token->claims()->get('roles', ['ROLE_USER']);

            return [
                'userId' => $sub,
                'roles' => $roles,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    public function getAccessTtlSeconds(): int
    {
        return min(900, max(60, $this->jwtAccessTtlSeconds));
    }

    private function getConfiguration(): Configuration
    {
        if ($this->configuration !== null) {
            return $this->configuration;
        }

        if (!is_file($this->jwtPrivateKeyPath) || !is_file($this->jwtPublicKeyPath)) {
            throw new \RuntimeException('Les clés JWT RS256 sont introuvables. Exécutez la génération OpenSSL documentée.');
        }

        $privateKey = $this->jwtPassphrase !== ''
            ? InMemory::file($this->jwtPrivateKeyPath, $this->jwtPassphrase)
            : InMemory::file($this->jwtPrivateKeyPath);

        $publicKey = InMemory::file($this->jwtPublicKeyPath);

        $this->configuration = Configuration::forAsymmetricSigner(
            new Sha256(),
            $privateKey,
            $publicKey
        );

        return $this->configuration;
    }
}
