<?php

namespace App\Filament\Resources\MediaFiles\Actions;

use App\Enums\MediaKind;
use App\Models\Media\MediaFolder;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Number;

/** Shared upload fields (library upload modal and the media picker). */
final class MediaUploadFields
{
    /** @param list<MediaKind>|null $kinds */
    public static function file(string $name = 'files', bool $multiple = true, ?array $kinds = null): FileUpload
    {
        $kinds ??= MediaKind::cases();
        $mimes = array_merge(...array_map(fn (MediaKind $k) => array_keys($k->mimes()), $kinds));
        $maxBytes = max(array_map(fn (MediaKind $k) => $k->maxBytes(), $kinds));

        $limits = collect($kinds)
            ->map(fn (MediaKind $k) => $k->label().' up to '.Number::fileSize($k->maxBytes()))
            ->implode(' · ');

        return FileUpload::make($name)
            ->label($multiple ? 'Files' : 'File')
            ->multiple($multiple)
            ->maxFiles($multiple ? 100 : 1)
            ->maxParallelUploads(10)
            ->storeFiles(false)
            ->acceptedFileTypes($mimes)
            ->maxSize((int) floor($maxBytes / 1024))
            ->helperText($limits.'. The original is kept exactly as uploaded.')
            ->required();
    }

    public static function folder(): Select
    {
        return Select::make('folder_id')
            ->label('Folder')
            ->options(fn () => MediaFolder::orderBy('name')->pluck('name', 'id'))
            ->searchable()
            ->createOptionForm([TextInput::make('name')->required()->maxLength(100)->unique('media_folders', 'name')])
            ->createOptionUsing(fn (array $data) => MediaFolder::create($data)->getKey());
    }

    public static function visibility(): Select
    {
        return Select::make('visibility')
            ->label('Who can open these files?')
            ->options([
                'default' => 'Default for the file type (images & videos public, PDFs private)',
                'public' => 'Public: can be shown on the website',
                'private' => 'Private: staff only',
            ])
            ->default('default')
            ->selectablePlaceholder(false);
    }

    public static function allowDuplicates(): Toggle
    {
        return Toggle::make('allow_duplicates')
            ->label('Upload even if an identical file already exists')
            ->helperText('Off by default: identical files are skipped so the existing one can be reused.');
    }
}
