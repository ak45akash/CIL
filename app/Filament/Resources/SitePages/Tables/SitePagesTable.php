<?php

namespace App\Filament\Resources\SitePages\Tables;

use App\Models\Site\SitePage;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SitePagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->paginated(false)
            ->columns([
                TextColumn::make('title')->label('Page')->description(fn (SitePage $record) => $record->path())->weight('medium'),
                TextColumn::make('draft_state')
                    ->label('Changes')
                    ->badge()
                    ->state(fn (SitePage $record) => $record->hasDraft() ? 'Unpublished changes' : 'Up to date')
                    ->color(fn (SitePage $record) => $record->hasDraft() ? 'warning' : 'success'),
                TextColumn::make('draft_updated_at')->label('Draft saved')->since()->placeholder('—'),
                TextColumn::make('published_at')->label('Last published')->since()->placeholder('Initial content'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
