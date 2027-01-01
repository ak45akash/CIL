<?php

namespace App\Filament\Resources\VideographyItems\Pages;

use App\Enums\MediaKind;
use App\Filament\Resources\MediaFiles\Actions\MediaUploadFields;
use App\Filament\Resources\MediaFiles\Actions\UploadMediaAction;
use App\Filament\Resources\VideographyItems\VideographyItemResource;
use App\Models\Media\MediaFile;
use App\Models\Media\MediaFolder;
use App\Models\Videography\VideographyItem;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListVideographyItems extends ListRecords
{
    protected static string $resource = VideographyItemResource::class;

    public function getSubheading(): ?string
    {
        return 'All '.number_format(VideographyItem::count()).' videos are here, newest first. '
            .'Use the search box to find any code, however old.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New video'),
            Action::make('import')
                ->label('Bulk import (CSV)')
                ->icon(Heroicon::OutlinedTableCells)
                ->color('gray')
                ->visible(fn () => auth()->user()->can('import', VideographyItem::class))
                ->url(VideographyItemResource::getUrl('import')),
            ActionGroup::make([
                Action::make('uploadVideos')
                    ->label('Upload video files')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->visible(fn () => auth()->user()->can('create', MediaFile::class))
                    ->modalHeading('Upload video files')
                    ->modalDescription('Videos and poster images go into the media library folder “'.config('videography.media_folder').'” as private files; visitors only see them through a published video page. In the CSV, refer to each file by its exact file name.')
                    ->schema([MediaUploadFields::file('files', multiple: true, kinds: [MediaKind::Video, MediaKind::Image])])
                    ->action(function (array $data) {
                        $folder = MediaFolder::firstOrCreate(['name' => config('videography.media_folder')]);
                        UploadMediaAction::notify(UploadMediaAction::ingest($data['files'] ?? [], ['folder_id' => $folder->id, 'is_public' => false]));
                    }),
                Action::make('template')
                    ->label('Download CSV template')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(route('admin.videography.template'))
                    ->visible(fn () => auth()->user()->can('import', VideographyItem::class)),
            ])->label('More')->button()->color('gray'),
        ];
    }
}
