<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Actions\Certificates\CertificateManager;
use App\Exceptions\CertificateCodeException;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\Media\MediaFile;
use App\Support\Certificates\CertificateCode;
use App\Support\SiteSettings;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCertificate extends CreateRecord
{
    protected static string $resource = CertificateResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $simple = ! app(SiteSettings::class)->certificateDetailsEnabled();
        $existing = $data['existing_code'] ?? null;

        if ($simple) {
            // The file name is the ID. It is never renamed and no code is
            // generated: a wrong or duplicate name is a clear error.
            $media = isset($data['report_media_id']) ? MediaFile::find($data['report_media_id']) : null;
            $stem = $media ? pathinfo((string) $media->original_filename, PATHINFO_FILENAME) : '';

            if (! CertificateCode::isValid($stem)) {
                Notification::make()->danger()->title('Certificate not created')
                    ->body('The file name is the certificate ID. Name the file with its code (YYYYMMDDNN, for example 2027010101.jpg) and upload it again. The website never renames files or generates codes.')
                    ->persistent()->send();
                $this->halt();
            }

            if (CertificateCode::isTaken($stem)) {
                Notification::make()->danger()->title('Certificate not created')
                    ->body("The ID {$stem} already exists. The file was not renamed; check the file name and upload it with its correct ID.")
                    ->persistent()->send();
                $this->halt();
            }

            $existing = $stem;
            $data['report_public'] = true;
        }

        try {
            $certificate = app(CertificateManager::class)->create(auth()->user(), $data, null, $existing);

            if ($simple && auth()->user()->can('publish', $certificate)) {
                $certificate = app(CertificateManager::class)->publish(auth()->user(), $certificate);
            }

            return $certificate;
        } catch (CertificateCodeException $e) {
            Notification::make()->danger()->title('Certificate not created')->body($e->getMessage())->persistent()->send();
            $this->halt();
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Certificate '.$this->getRecord()->code.' created';
    }
}
