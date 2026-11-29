<?php

namespace App\Support\RichContent;

use App\Enums\MediaKind;
use App\Filament\Forms\Components\MediaPicker;
use App\Models\Media\MediaFile;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Support\Icons\Heroicon;

/** Inserts a video from the media library into rich content. */
class LibraryVideoBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'library-video';
    }

    public static function getLabel(): string
    {
        return 'Video from library';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedFilm;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalHeading('Insert a video from the media library')
            ->schema([
                MediaPicker::make('media_id')->label('Video')->kinds([MediaKind::Video])->required(),
                Textarea::make('caption')->rows(2)->maxLength(500),
            ]);
    }

    public static function getPreviewLabel(array $config): string
    {
        $media = self::media($config, publicOnly: false);

        return $media ? "Video: {$media->title}" : 'Video (missing from library)';
    }

    public static function toHtml(array $config, array $data): ?string
    {
        $media = self::media($config);

        return $media ? view('components.rich.library-video', [
            'media' => $media,
            'caption' => filled($config['caption'] ?? null) ? (string) $config['caption'] : null,
        ])->render() : '';
    }

    public static function media(array $config, bool $publicOnly = true): ?MediaFile
    {
        $id = filter_var($config['media_id'] ?? null, FILTER_VALIDATE_INT);

        return $id ? MediaFile::with('derivatives')->whereKey($id)->where('kind', MediaKind::Video)
            ->when($publicOnly, fn ($q) => $q->where('is_public', true))->first() : null;
    }
}
