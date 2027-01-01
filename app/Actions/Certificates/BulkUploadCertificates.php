<?php

namespace App\Actions\Certificates;

use App\Actions\Media\StoreMediaFile;
use App\Actions\Media\TrashMediaFile;
use App\Exceptions\CertificateCodeException;
use App\Exceptions\DuplicateMediaException;
use App\Exceptions\MediaRejectedException;
use App\Models\Certificates\Certificate;
use App\Models\User;
use App\Support\Certificates\CertificateCode;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Bulk certificate upload: many JPEG/PDF files at once, each file name is
 * the certificate ID exactly as given (never renamed, no code generated).
 * Each file succeeds or fails on its own; a duplicate ID is refused with a
 * clear message and the other files still go through.
 */
class BulkUploadCertificates
{
    public function __construct(
        private StoreMediaFile $store,
        private CertificateManager $certificates,
        private TrashMediaFile $trash,
    ) {}

    /**
     * @param  iterable<array{path: string, name: string}>  $files
     * @return array{created: list<Certificate>, failed: list<string>}
     */
    public function handle(User $actor, iterable $files): array
    {
        if ($actor->cannot('create', Certificate::class)) {
            throw new AuthorizationException;
        }

        $created = [];
        $failed = [];

        foreach ($files as $file) {
            $name = basename((string) $file['name']);
            $stem = pathinfo($name, PATHINFO_FILENAME);

            try {
                $stem = CertificateCode::validateName($stem);

                if (CertificateCode::isTaken($stem)) {
                    throw new CertificateCodeException("The ID {$stem} already exists. The file was not renamed; check the file name and upload it with its correct ID.");
                }

                $media = $this->store->handle($actor, (string) $file['path'], $name, ['is_public' => false]);

                if (! in_array($media->mime_type, ['image/jpeg', 'application/pdf'], true)) {
                    $this->discard($actor, $media);
                    throw new CertificateCodeException('Only a JPEG image or a PDF file can be uploaded as a certificate.');
                }

                try {
                    $certificate = $this->certificates->create($actor, [
                        'report_media_id' => $media->id,
                        'report_public' => true,
                    ], null, $stem);
                } catch (\Throwable $e) {
                    $this->discard($actor, $media);
                    throw $e;
                }

                if ($actor->can('publish', $certificate)) {
                    $certificate = $this->certificates->publish($actor, $certificate);
                }

                $created[] = $certificate;
            } catch (CertificateCodeException|MediaRejectedException $e) {
                $failed[] = "{$name}: {$e->getMessage()}";
            } catch (DuplicateMediaException) {
                $failed[] = "{$name}: this exact file is already in the media library, so it was not uploaded again.";
            }
        }

        return ['created' => $created, 'failed' => $failed];
    }

    /** Remove a just-stored file whose certificate could not be created. */
    private function discard(User $actor, $media): void
    {
        try {
            $this->trash->trash($actor, $media);
            $this->trash->purge($actor, $media->fresh());
        } catch (\Throwable) {
            // Leave it in the library rather than fail the whole batch.
        }
    }
}
