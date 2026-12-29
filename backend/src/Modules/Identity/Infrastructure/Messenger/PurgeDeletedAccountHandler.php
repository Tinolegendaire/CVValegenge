<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Messenger;

use App\Modules\Identity\Application\Message\PurgeDeletedAccountMessage;
use App\Modules\Identity\Domain\Entity\UploadedFile;
use App\Modules\Identity\Infrastructure\Repository\UserRepository;
use App\Modules\Resume\Infrastructure\Storage\SecurePhotoUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
final class PurgeDeletedAccountHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly SecurePhotoUploadService $photoUploadService,
    ) {
    }

    public function __invoke(PurgeDeletedAccountMessage $message): void
    {
        if (!Uuid::isValid($message->userId)) {
            return;
        }

        $user = $this->userRepository->find(Uuid::fromString($message->userId));
        if ($user === null) {
            return;
        }

        $files = $this->entityManager->getRepository(UploadedFile::class)->findBy(['user' => $user]);
        foreach ($files as $file) {
            $this->photoUploadService->deleteFile($file);
        }

        $this->entityManager->flush();
    }
}
