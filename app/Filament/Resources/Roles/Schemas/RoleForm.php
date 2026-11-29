<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Enums\StaffRole;
use App\Support\Access\Permissions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        $isLocked = fn (?Role $record): bool => $record?->name === StaffRole::SuperAdmin->value;
        $readOnly = fn (?Role $record): bool => $record !== null && ! (auth()->user()?->can('update', $record) ?? false);

        $moduleSections = [];

        foreach (Permissions::MODULES as $module => $definition) {
            $options = collect($definition['abilities'])
                ->mapWithKeys(fn (string $label, string $ability) => ["{$module}.{$ability}" => $label])
                ->all();

            $moduleSections[] = CheckboxList::make("permissions_{$module}")
                ->label($definition['label'])
                ->options($options)
                ->columns(3)
                ->bulkToggleable()
                ->disabled(fn (?Role $record): bool => $readOnly($record));
        }

        return $schema
            ->columns(1)
            ->components([
                Section::make('Role')
                    ->schema([
                        TextInput::make('name')
                            ->label('Role key')
                            ->required()
                            ->maxLength(64)
                            ->regex('/^[a-z][a-z0-9_]*$/')
                            ->helperText('Lowercase letters, numbers and underscores, e.g. "regional_editor". Built-in role keys cannot be changed.')
                            ->unique(table: 'roles', column: 'name', ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state) => Str::snake((string) $state))
                            ->disabled(fn (?Role $record): bool => $readOnly($record) || ($record !== null && StaffRole::isSystemRole($record->name))),
                        Text::make(fn (?Role $record): string => StaffRole::tryFrom((string) $record?->name)?->description() ?? '')
                            ->visible(fn (?Role $record): bool => StaffRole::tryFrom((string) $record?->name) !== null),
                    ]),
                Section::make('Permissions')
                    ->description(fn (?Role $record): string => $isLocked($record)
                        ? 'Super Admin always has every permission. This cannot be changed.'
                        : 'Changes apply immediately to everyone with this role.')
                    ->schema($moduleSections),
            ]);
    }
}
