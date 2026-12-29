<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Modules\Identity\Domain\Entity\RefreshToken;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Identity\Infrastructure\Repository\RefreshTokenRepository;
use App\Modules\Identity\Infrastructure\Security\JwtTokenManager;
use App\Modules\Identity\Infrastructure\Security\RefreshTokenManager;
use App\Modules\Resume\Domain\Entity\Resume;
use App\Modules\Resume\Infrastructure\Storage\SecurePhotoUploadService;
use App\Modules\Resume\Presentation\Security\ResumeVoter;
use App\Modules\Shared\Domain\Enum\PlanTier;
use App\Modules\Shared\Domain\Exception\DomainException;
use App\Modules\Shared\Domain\Service\AuditLoggerInterface;
use App\Modules\Template\Domain\Entity\ResumeTemplate;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Component\Uid\Uuid;

final class AuthSecurityTest extends TestCase
{
    public function testJwtRs256ValidationAndTamperRejection(): void
    {
        $res = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        self::assertNotFalse($res);
        openssl_pkey_export($res, $privPem);
        $details = openssl_pkey_get_details($res);
        self::assertIsArray($details);
        $pubPem = $details['key'];

        $privPath = tempnam(sys_get_temp_dir(), 'jwt_priv_');
        $pubPath = tempnam(sys_get_temp_dir(), 'jwt_pub_');
        self::assertNotFalse($privPath);
        self::assertNotFalse($pubPath);

        file_put_contents($privPath, $privPem);
        file_put_contents($pubPath, $pubPem);

        try {
            $manager = new JwtTokenManager($privPath, $pubPath, '', 900);
            $user = new User('alice@example.com', 'hash');
            $jwt = $manager->createAccessToken($user);

            $parsed = $manager->parseAndValidate($jwt);
            self::assertNotNull($parsed);
            self::assertSame($user->getId()->toRfc4122(), $parsed['userId']);

            // Tamper signature
            $parts = explode('.', $jwt);
            $parts[2] = str_repeat('A', 20);
            self::assertNull($manager->parseAndValidate(implode('.', $parts)));
        } finally {
            @unlink($privPath);
            @unlink($pubPath);
        }
    }

    public function testRefreshTokenReuseTriggersFamilyRevocation(): void
    {
        $user = new User('alice@example.com', 'hash');
        $user->activate();
        $familyId = Uuid::v7();
        $usedToken = new RefreshToken(
            $user,
            hash('sha256', 'replayed_token'),
            $familyId,
            'Chrome sur Windows',
            hash('sha256', '127.0.0.1'),
            new \DateTimeImmutable('+7 days')
        );
        $usedToken->markUsed();

        $repo = $this->createMock(RefreshTokenRepository::class);
        $repo->method('findByTokenHash')->willReturn($usedToken);
        $repo->expects(self::once())->method('revokeFamily')->with($familyId);

        $audit = $this->createMock(AuditLoggerInterface::class);
        $audit->expects(self::once())->method('log');

        $manager = new RefreshTokenManager(
            $this->createMock(EntityManagerInterface::class),
            $repo,
            $audit,
            1209600,
            'test_secret',
            'test'
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Réutilisation de jeton détectée');

        $manager->rotate('replayed_token', Request::create('/api/v1/auth/refresh', 'POST'));
    }

    public function testResumeVoterBlocksCrossUserIdorAccess(): void
    {
        $owner = new User('owner@example.com', 'hash');
        $attacker = new User('attacker@example.com', 'hash');
        $template = new ResumeTemplate('ats-classic', 'Classic', 'Desc', PlanTier::FREE, [], ['#0F172A'], ['Calibri']);
        $resume = new Resume($owner, $template, 'Mon CV');

        $voter = new ResumeVoter();

        $ownerToken = new UsernamePasswordToken($owner, 'api', $owner->getRoles());
        $attackerToken = new UsernamePasswordToken($attacker, 'api', $attacker->getRoles());

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($ownerToken, $resume, [ResumeVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($attackerToken, $resume, [ResumeVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($attackerToken, $resume, [ResumeVoter::EDIT]));
    }

    public function testRejectsMaliciousPhpFileDisguisedAsJpg(): void
    {
        $user = new User('uploader@example.com', 'hash');
        $tmpPayload = tempnam(sys_get_temp_dir(), 'evil_');
        self::assertNotFalse($tmpPayload);
        file_put_contents($tmpPayload, '<?php echo "pwned"; ?>');

        try {
            $uploaded = new UploadedFile($tmpPayload, 'avatar.jpg', 'image/jpeg', null, true);
            $service = new SecurePhotoUploadService(
                $this->createMock(EntityManagerInterface::class),
                sys_get_temp_dir() . '/profilats_test_avatars'
            );

            $this->expectException(DomainException::class);
            $this->expectExceptionMessage('Format d\'image non autorisé');

            $service->storeSafePhoto($user, $uploaded);
        } finally {
            @unlink($tmpPayload);
        }
    }
}
