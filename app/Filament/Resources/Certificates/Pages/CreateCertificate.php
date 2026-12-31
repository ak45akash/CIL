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
use Illuminate\Support\Carbon;

class CreateCertificate extends CreateRecord
{
    protected static string $resource = CertificateResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $simple = ! app(SiteSettings::class)->certificateDetailsEnabled();
        $existing = ($data['code_mode'] ?? 'generate') === 'existing' ? ($data['existing_code'] ?? null) : null;
        $issueDate = ! $existing && filled($data['issue_date'] ?? null) ? Carbon::parse($data['issue_date']) : null;

        if ($simple) {
            // Code from the file name when it is a valid unused code,
            // otherwise the next auto sequence for today.
            $media = isset($data['report_media_id']) ? MediaFile::find($data['report_media_id']) : null;
            $stem = $media ? pathinfo((string) $media->original_filename, PATHINFO_FILENAME) : '';
            $existing = CertificateCode::isValid($stem) && ! CertificateCode::isTaken($stem) ? $stem : null;
            $issueDate = null;
            $data['report_public'] = true;
        }

        try {
            $certificate = app(CertificateManager::class)->create(auth()->user(), $data, $issueDate, $existing);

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
