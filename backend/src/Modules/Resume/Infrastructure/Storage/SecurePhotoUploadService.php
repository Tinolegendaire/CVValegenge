<?php

declare(strict_types=1);

namespace App\Modules\Resume\Infrastructure\Storage;

use App\Modules\Identity\Domain\Entity\UploadedFile as UploadedFileEntity;
use App\Modules\Identity\Domain\Entity\User;
use App\Modules\Shared\Domain\Exception\DomainException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

final class SecurePhotoUploadService
{
    private const MAX_SIZE_BYTES = 2_097_152; // 2 MiB
    private const MAX_DIMENSION_PX = 2000;
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly string $avatarStorageDir,
    ) {
    }

    public function storeSafePhoto(User $user, UploadedFile $file): UploadedFileEntity
    {
        if (!$file->isValid()) {
            throw new DomainException('Téléversement invalide.', 'INVALID_UPLOAD', 400);
        }

        if (($file->getSize() ?? 0) > self::MAX_SIZE_BYTES) {
            throw new DomainException('L\'image dépasse la taille maximale de 2 Mo.', 'FILE_TOO_LARGE', 400);
        }

        $tmpPath = $file->getPathname();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($tmpPath);

        if (!is_string($detectedMime) || !array_key_exists($detectedMime, self::ALLOWED_MIME_TYPES)) {
            throw new DomainException('Format d\'image non autorisé. Formats acceptés : JPEG, PNG, WebP.', 'INVALID_MIME_TYPE', 400);
        }

        $clientExt = strtolower($file->getClientOriginalExtension());
        if (!in_array($clientExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new DomainException('Extension de fichier non autorisée.', 'INVALID_EXTENSION', 400);
        }

        $imageInfo = @getimagesize($tmpPath);
        if (!is_array($imageInfo)) {
            throw new DomainException('Fichier image corrompu.', 'CORRUPTED_IMAGE', 400);
        }

        [$width, $height] = [$imageInfo[0], $imageInfo[1]];
        if ($width < 50 || $height < 50 || $width > self::MAX_DIMENSION_PX || $height > self::MAX_DIMENSION_PX) {
            throw new DomainException(
                sprintf('Les dimensions doivent être comprises entre 50x50 et %dx%d pixels.', self::MAX_DIMENSION_PX, self::MAX_DIMENSION_PX),
                'INVALID_DIMENSIONS',
                400
            );
        }

        // Re-encode image completely via GD to strip EXIF metadata and any embedded payloads
        $sourceImage = match ($detectedMime) {
            'image/jpeg' => @imagecreatefromjpeg($tmpPath),
            'image/png' => @imagecreatefrompng($tmpPath),
            'image/webp' => @imagecreatefromwebp($tmpPath),
        };

        if (!$sourceImage instanceof \GdImage) {
            throw new DomainException('Impossible de décoder l\'image.', 'IMAGE_DECODE_FAILED', 400);
        }

        $canvas = imagecreatetruecolor($width, $height);
        if (!$canvas instanceof \GdImage) {
            imagedestroy($sourceImage);
            throw new \RuntimeException('Erreur GD lors du réencodage.');
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        if ($white !== false) {
            imagefill($canvas, 0, 0, $white);
        }
        imagecopy($canvas, $sourceImage, 0, 0, 0, 0, $width, $height);
        imagedestroy($sourceImage);

        if (!is_dir($this->avatarStorageDir) && !mkdir($this->avatarStorageDir, 0750, true) && !is_dir($this->avatarStorageDir)) {
            imagedestroy($canvas);
            throw new \RuntimeException('Impossible de créer le dossier de stockage sécurisé.');
        }

        $storageKey = Uuid::v7()->toRfc4122() . '.jpg';
        $targetPath = $this->resolveSafePath($storageKey);

        $saved = imagejpeg($canvas, $targetPath, 88);
        imagedestroy($canvas);

        if (!$saved || !is_file($targetPath)) {
            throw new \RuntimeException('Échec de l\'enregistrement de l\'image réencodée.');
        }

        $finalSize = filesize($targetPath) ?: 0;
        $entity = new UploadedFileEntity($user, $storageKey, 'image/jpeg', $finalSize, $width, $height, 'RESUME_PHOTO');
        $this->entityManager->persist($entity);

        return $entity;
    }

    public function readBytes(UploadedFileEntity $file): string
    {
        $path = $this->resolveSafePath($file->getStorageKey());
        if (!is_file($path)) {
            throw new DomainException('Fichier introuvable.', 'FILE_NOT_FOUND', 404);
        }

        $bytes = file_get_contents($path);
        if ($bytes === false) {
            throw new \RuntimeException('Lecture impossible.');
        }

        return $bytes;
    }

    public function deleteFile(UploadedFileEntity $file): void
    {
        $path = $this->resolveSafePath($file->getStorageKey());
        if (is_file($path)) {
            @unlink($path);
        }
        $this->entityManager->remove($file);
    }

    private function resolveSafePath(string $storageKey): string
    {
        $baseDir = realpath($this->avatarStorageDir) ?: $this->avatarStorageDir;
        $cleanName = basename($storageKey);
        $resolved = $baseDir . DIRECTORY_SEPARATOR . $cleanName;

        if (!str_starts_with($resolved, $baseDir . DIRECTORY_SEPARATOR)) {
            throw new DomainException('Chemin de stockage invalide.', 'INVALID_STORAGE_PATH', 400);
        }

        return $resolved;
    }
}
