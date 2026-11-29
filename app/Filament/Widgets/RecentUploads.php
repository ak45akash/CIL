<?php

namespace App\Filament\Widgets;

use App\Models\Media\MediaFile;
use Filament\Widgets\Widget;

class RecentUploads extends Widget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 4;

    protected string $view = 'filament.widgets.recent-uploads';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('media.view') ?? false;
    }

    public function files()
    {
        return MediaFile::with(['derivatives', 'uploader'])->latest()->limit(6)->get();
    }
}
