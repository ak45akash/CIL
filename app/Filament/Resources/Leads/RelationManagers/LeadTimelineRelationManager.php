<?php

namespace App\Filament\Resources\Leads\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The lead's whole story, newest first: added, assigned, priority,
 * status changes, follow-ups and comments — each with its sub-firm.
 * Read-only; entries are written by the system, never by hand.
 */
class LeadTimelineRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $recordTitleAttribute = 'description';

    protected static ?string $title = 'Activity timeline';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Activity timeline')
            ->description('Status changes, comments, follow-ups, assignment and priority — for both sub-firms, newest first.')
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('author'))
            ->columns([
                TextColumn::make('description')
                    ->label('What happened')
                    ->wrap()
                    ->description(fn ($record) => ($record->author?->name ?? 'System')
                        .' · '.$record->created_at->format('d M Y, h:i A')),
                TextColumn::make('firm')
                    ->label('Sub-firm')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—')
                    ->placeholder('—'),
            ])
            ->headerActions([])
            ->recordActions([]);
    }
}
