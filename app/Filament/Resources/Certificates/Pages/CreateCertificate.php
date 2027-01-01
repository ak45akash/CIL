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
            // The file name is the ID, in any format. It is never renamed
            // and no code is generated: only a duplicate name (or a file
            // that is not JPEG/PDF) is refused.
            $media = isset($data['report_media_id']) ? MediaFile::find($data['report_media_id']) : null;
            $stem = $media ? pathinfo((string) $media->original_filename, PATHINFO_FILENAME) : '';

            if ($media && ! in_array($media->mime_type, ['image/jpeg', 'application/pdf'], true)) {
                Notification::make()->danger()->title('Certificate not created')
                    ->body('Only a JPEG image or a PDF file can be uploaded as a certificate.')
                    ->persistent()->send();
                $this->halt();
            }

            try {
                $stem = CertificateCode::validateName($stem);
            } catch (CertificateCodeException $e) {
                Notification::make()->danger()->title('Certificate not created')->body($e->getMessage())->persistent()->send();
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
