<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Filament\Support\AccessOptions;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')
                    ->label('Role')
                    ->formatStateUsing(fn (string $state): string => AccessOptions::roleLabel($state))
                    ->description(fn (Role $record): string => $record->name)
                    ->searchable(),
                TextColumn::make('users_count')->label('Staff')->sortable(),
                TextColumn::make('permissions_count')->label('Permissions')->sortable(),
            ])
            ->recordActions([
                EditAction::make()->label(fn (Role $record): string => auth()->user()?->can('update', $record) ? 'Edit' : 'View'),
                DeleteAction::make(),
            ])
            ->recordUrl(fn (Role $record): string => \App\Filament\Resources\Roles\RoleResource::getUrl('edit', ['record' => $record]));
    }
}
