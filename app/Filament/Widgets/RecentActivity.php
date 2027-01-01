<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Activities\ActivityResource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Spatie\Activitylog\Models\Activity;

class RecentActivity extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return auth()->user()?->can('activity.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent activity')
            ->query(Activity::query()->with('causer')->latest('id')->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('description')->wrap()->description(fn (Activity $r) => $r->causer?->name ?? ($r->properties['removed_staff'] ?? 'System / guest')),
                TextColumn::make('created_at')->label('When')->since(),
            ])
            ->recordUrl(fn (Activity $r) => ActivityResource::getUrl('view', ['record' => $r]));
    }
}
