<?php

namespace App\Service;

use App\Entity\Image;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints\Image as ImageConstraint;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ImageDownloader
{
    private const MAX_IMAGE_BYTES = 15 * 1024 * 1024;
    private const ALLOWED_IMAGE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    public function __construct(
        private RemoteUrlFetcher $remoteUrlFetcher,
        private ValidatorInterface $validator,
        private string $uploadDirectory,
    ) {
    }

    public function download(Image $image): void
    {
        $url = (string) $image->getUrl();
        if ($url === '') {
            throw new RemoteUrlException('Image has no remote URL.');
        }

        $this->ensureUploadDirectoryExists();

        $baseName = bin2hex(random_bytes(16));
        $temporaryPath = $this->uploadDirectory.'/'.$baseName.'.tmp';

        try {
            $this->remoteUrlFetcher->downloadToFile($url, $temporaryPath, self::MAX_IMAGE_BYTES);

            $downloadedFile = new File($temporaryPath);
            $violations = $this->validator->validate($downloadedFile, [
                new ImageConstraint(
                    maxSize: self::MAX_IMAGE_BYTES,
                    mimeTypes: self::ALLOWED_IMAGE_MIME_TYPES,
                    maxWidth: 10000,
                    maxHeight: 10000,
                    detectCorrupted: true,
                ),
            ]);

            if (count($violations) > 0) {
                throw new RemoteUrlException(sprintf(
                    '"%s" is not a valid image: %s',
                    $url,
                    $violations->get(0)->getMessage()
                ));
            }

            $fileName = $baseName.'.'.($downloadedFile->guessExtension() ?? 'jpg');
            $targetPath = $this->uploadDirectory.'/'.$fileName;

            try {
                $moved = PhpErrors::run(static fn () => rename($temporaryPath, $targetPath));
            } catch (\ErrorException $exception) {
                throw new RemoteUrlException(sprintf('Could not store image "%s".', $url), 0, $exception);
            }

            if (!$moved) {
                throw new RemoteUrlException(sprintf('Could not store image "%s".', $url));
            }

            $image->setLocalFileName($fileName);
        } finally {
            if (is_file($temporaryPath)) {
                try {
                    PhpErrors::run(static fn () => unlink($temporaryPath));
                } catch (\ErrorException) {
                    // Cleanup is best-effort and must not mask the original failure.
                }
            }
        }
    }

    private function ensureUploadDirectoryExists(): void
    {
        if (is_dir($this->uploadDirectory)) {
            return;
        }

        $directory = $this->uploadDirectory;

        try {
            PhpErrors::run(static fn () => mkdir($directory, 0775, true));
        } catch (\ErrorException $exception) {
            if (!is_dir($directory)) {
                throw new RemoteUrlException(sprintf('Could not create upload directory "%s".', $directory), 0, $exception);
            }
        }

        if (!is_dir($directory)) {
            throw new RemoteUrlException(sprintf('Could not create upload directory "%s".', $directory));
        }
    }
}
