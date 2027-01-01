<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Actions\Certificates\BulkUploadCertificates;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Filament\Resources\MediaFiles\Actions\MediaUploadFields;
use App\Filament\Resources\MediaFiles\Actions\UploadMediaAction;
use App\Enums\MediaKind;
use App\Models\Certificates\Certificate;
use App\Models\Media\MediaFile;
use App\Models\Media\MediaFolder;
use App\Support\SiteSettings;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCertificates extends ListRecords
{
    protected static string $resource = CertificateResource::class;

    public function getSubheading(): ?string
    {
        $total = Certificate::count();
        $oldest = Certificate::min('issue_date');

        return 'All '.number_format($total).' certificates are here'.($oldest ? ', from '.date('d M Y', strtotime($oldest)) : '')
            .', newest first. Use the search box to find any code, however old.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New certificate'),
            Action::make('bulkUploadCertificates')
                ->label('Bulk upload certificates')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->visible(fn () => auth()->user()->can('create', Certificate::class) && auth()->user()->can('create', MediaFile::class))
                ->modalHeading('Bulk upload certificates')
                ->modalDescription('Upload up to 100 certificate JPEG or PDF files at once. Each file name is the certificate ID, exactly as given — files are never renamed and no code is generated. A duplicate ID is refused and reported; the other files still upload and publish.')
                ->modalSubmitActionLabel('Upload certificates')
                ->schema([MediaUploadFields::file('files', multiple: true, kinds: [MediaKind::Pdf, MediaKind::Image])])
                ->action(function (array $data) {
                    $files = collect($data['files'] ?? [])->map(fn ($file) => [
                        'path' => $file->getRealPath(),
                        'name' => $file->getClientOriginalName(),
                    ])->all();

                    $result = app(BulkUploadCertificates::class)->handle(auth()->user(), $files);
                    $created = count($result['created']);

                    Notification::make()
                        ->title($created === 1 ? '1 certificate uploaded' : "{$created} certificates uploaded")
                        ->body($result['failed'] ? implode("\n", $result['failed']) : null)
                        ->{$result['failed'] ? 'warning' : 'success'}()
                        ->persistent($result['failed'] !== [])
                        ->send();
                }),
            Action::make('import')
                ->label('Bulk import (CSV)')
                ->icon(Heroicon::OutlinedTableCells)
                ->color('gray')
                ->visible(fn () => app(SiteSettings::class)->certificateDetailsEnabled() && auth()->user()->can('import', Certificate::class))
                ->url(CertificateResource::getUrl('import')),
            ActionGroup::make([
                Action::make('uploadReports')
                    ->label('Upload report files')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->visible(fn () => app(SiteSettings::class)->certificateDetailsEnabled() && auth()->user()->can('create', MediaFile::class))
                    ->modalHeading('Upload report files')
                    ->modalDescription('PDFs and images go into the media library folder “'.config('certificates.media_folder').'” as private files. In the CSV, refer to each file by its exact file name.')
                    ->schema([MediaUploadFields::file('files', multiple: true, kinds: [MediaKind::Pdf, MediaKind::Image])])
                    ->action(function (array $data) {
                        $folder = MediaFolder::firstOrCreate(['name' => config('certificates.media_folder')]);
                        UploadMediaAction::notify(UploadMediaAction::ingest($data['files'] ?? [], ['folder_id' => $folder->id, 'is_public' => false]));
                    }),
                Action::make('template')
                    ->label('Download CSV template')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(route('admin.certificates.template'))
                    ->visible(fn () => app(SiteSettings::class)->certificateDetailsEnabled() && auth()->user()->can('import', Certificate::class)),
            ])->label('More')->button()->color('gray'),
        ];
    }
}
