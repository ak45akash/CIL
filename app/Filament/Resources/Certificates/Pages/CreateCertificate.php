<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Actions\Certificates\CertificateManager;
use App\Exceptions\CertificateCodeException;
use App\Filament\Resources\Certificates\CertificateResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CreateCertificate extends CreateRecord
{
    protected static string $resource = CertificateResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $existing = ($data['code_mode'] ?? 'generate') === 'existing' ? ($data['existing_code'] ?? null) : null;
        $issueDate = ! $existing && filled($data['issue_date'] ?? null) ? Carbon::parse($data['issue_date']) : null;

        try {
            return app(CertificateManager::class)->create(auth()->user(), $data, $issueDate, $existing);
        } catch (CertificateCodeException $e) {
            Notification::make()->danger()->title('Certificate not created')->body($e->getMessage())->persistent()->send();
            $this->halt();
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Draft certificate '.$this->getRecord()->code.' created';
    }
}
