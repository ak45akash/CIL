<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Enums\MediaKind;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\Certificates\Certificate;
use App\Models\Media\MediaFile;
use Filament\Resources\Pages\Page;

class BulkUploadCertificatesPage extends Page
{
    protected static string $resource = CertificateResource::class;

    protected string $view = 'filament.certificates.bulk-upload';

    protected static ?string $title = 'Bulk upload certificates';

    public function mount(): void
    {
        abort_unless(
            auth()->user()?->can('create', Certificate::class) && auth()->user()?->can('create', MediaFile::class),
            403
        );
    }

    public function getBreadcrumbs(): array
    {
        return [
            CertificateResource::getUrl('index') => 'Certificates & reports',
            static::getUrl() => 'Bulk upload certificates',
        ];
    }

    public function maxFiles(): int
    {
        return 100;
    }

    public function limitsText(): string
    {
        return 'JPEG up to '.$this->mb(MediaKind::Image->maxBytes())
            .' · PDF up to '.$this->mb(MediaKind::Pdf->maxBytes()).' per file.';
    }

    private function mb(int $bytes): string
    {
        $mb = $bytes / 1024 / 1024;

        return (floor($mb) === $mb ? (string) (int) $mb : number_format($mb, 1)).' MB';
    }

    public function uploadUrl(): string
    {
        return route('admin.certificates.bulk-one');
    }

    public function listUrl(): string
    {
        return CertificateResource::getUrl('index');
    }
}
