<?php

namespace App\Filament\Resources\CertificateFields\Pages;

use App\Filament\Resources\CertificateFields\CertificateFieldResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCertificateFields extends ManageRecords
{
    protected static string $resource = CertificateFieldResource::class;

    public function getSubheading(): ?string
    {
        return 'The details recorded on each certificate. The starting list is a placeholder until CIL confirms the real fields. Drag to reorder.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add field')];
    }
}
