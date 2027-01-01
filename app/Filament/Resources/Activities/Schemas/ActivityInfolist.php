<?php

namespace App\Filament\Resources\Activities\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Activitylog\Models\Activity;

class ActivityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $flatten = fn ($state): array => collect($state ?? [])
            ->map(fn ($value) => is_scalar($value) || $value === null ? (string) $value : json_encode($value, JSON_UNESCAPED_SLASHES))
            ->all();

        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('created_at')->label('When')->dateTime('d M Y, H:i:s'),
                        TextEntry::make('log_name')->label('Area')->badge(),
                        TextEntry::make('event')->placeholder('—'),
                        TextEntry::make('description')->columnSpanFull(),
                        TextEntry::make('causer.name')->label('By')->state(fn ($record): string => $record->causer?->name ?? ($record->properties['removed_staff'] ?? 'System / guest')),
                        TextEntry::make('subject_type')->label('Record')
                            ->formatStateUsing(fn (?string $state, Activity $record) => $state ? class_basename($state).' #'.$record->subject_id : '—'),
                    ]),
                Section::make('Changes')
                    ->columns(2)
                    ->visible(fn (Activity $record): bool => filled($record->attribute_changes))
                    ->schema([
                        KeyValueEntry::make('attribute_changes.old')->label('Before')
                            ->state(fn (Activity $record) => $flatten($record->attribute_changes['old'] ?? [])),
                        KeyValueEntry::make('attribute_changes.attributes')->label('After')
                            ->state(fn (Activity $record) => $flatten($record->attribute_changes['attributes'] ?? [])),
                    ]),
                Section::make('Details')
                    ->visible(fn (Activity $record): bool => filled($record->properties) && $record->properties->isNotEmpty())
                    ->schema([
                        KeyValueEntry::make('properties')->hiddenLabel()
                            ->state(fn (Activity $record) => $flatten($record->properties?->all())),
                    ]),
            ]);
    }
}
