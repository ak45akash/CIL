<?php

namespace App\Support\RichContent;

use App\Enums\MediaKind;
use App\Filament\Forms\Components\MediaPicker;
use App\Models\Media\MediaFile;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Support\Icons\Heroicon;

/** Inserts an image from the media library into rich content. */
class LibraryImageBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'library-image';
    }

    public static function getLabel(): string
    {
        return 'Image from library';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedPhoto;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalHeading('Insert an image from the media library')
            ->modalDescription('Alternative text comes from the media library unless you override it here.')
            ->schema([
                MediaPicker::make('media_id')->label('Image')->kinds([MediaKind::Image])->required(),
                Textarea::make('alt')->label('Alternative text override')->rows(2)->maxLength(500),
                Textarea::make('caption')->rows(2)->maxLength(500),
                Select::make('width')
                    ->options(['content' => 'Text width', 'wide' => 'Wide', 'small' => 'Small (centred)'])
                    ->default('content')
                    ->selectablePlaceholder(false),
            ]);
    }

    public static function getPreviewLabel(array $config): string
    {
        $media = self::media($config);

        return $media ? "Image: {$media->title}" : 'Image (missing from library)';
    }

    public static function toPreviewHtml(array $config): ?string
    {
        $media = self::media($config, publicOnly: false);

        if (! $media) {
            return '<p style="color:#b42318">This image is no longer in the media library.</p>';
        }

        return sprintf(
            '<img src="%s" alt="" style="max-height:14rem;width:auto;border-radius:.375rem">%s',
            e($media->thumbnailUrl() ?? ''),
            $media->is_public ? '' : '<p style="color:#93370d;font-size:.8rem">This image is private and will not show on the website.</p>',
        );
    }

    public static function toHtml(array $config, array $data): ?string
    {
        $media = self::media($config);

        return $media ? view('components.rich.library-image', [
            'media' => $media,
            'alt' => filled($config['alt'] ?? null) ? (string) $config['alt'] : null,
            'caption' => filled($config['caption'] ?? null) ? (string) $config['caption'] : null,
            'width' => in_array($config['width'] ?? null, ['content', 'wide', 'small'], true) ? $config['width'] : 'content',
        ])->render() : '';
    }

    public static function media(array $config, bool $publicOnly = true): ?MediaFile
    {
        $id = filter_var($config['media_id'] ?? null, FILTER_VALIDATE_INT);

        if (! $id) {
            return null;
        }

        return MediaFile::with('derivatives')
            ->whereKey($id)
            ->where('kind', MediaKind::Image)
            ->when($publicOnly, fn ($q) => $q->where('is_public', true))
            ->first();
    }
}
