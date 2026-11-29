<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Support\AccessOptions;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $canAssign = fn (?User $record): bool => auth()->user()?->can('assignRoles', [User::class, $record]) ?? false;

        return $schema
            ->columns(1)
            ->components([
                Section::make('Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('job_title')->maxLength(255),
                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(table: 'users', column: 'email', ignoreRecord: true)
                            ->helperText('Used to sign in.'),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->rule(Password::default())
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): string => $operation === 'create'
                                ? 'At least 12 characters with letters and numbers. Share it securely.'
                                : 'Leave blank to keep the current password.'),
                    ]),

                Section::make('Access')
                    ->description('Roles grant sets of permissions. Only a Super Admin can change access, and never on their own account.')
                    ->schema([
                        Text::make('You cannot change your own roles or permissions.')
                            ->visible(fn (?User $record): bool => $record !== null && auth()->user()?->is($record)),
                        CheckboxList::make('roles')
                            ->label('Roles')
                            ->options(fn () => AccessOptions::roles())
                            ->descriptions(fn () => AccessOptions::roleDescriptions())
                            ->columns(2)
                            ->required()
                            ->minItems(1)
                            ->disabled(fn (?User $record): bool => ! $canAssign($record))
                            ->dehydrated(fn (?User $record): bool => $canAssign($record)),
                        CheckboxList::make('direct_permissions')
                            ->label('Extra permissions for this person only')
                            ->helperText('Optional. Added on top of the role permissions above.')
                            ->options(fn () => AccessOptions::permissions())
                            ->columns(2)
                            ->searchable()
                            ->bulkToggleable()
                            ->visible(fn (?User $record): bool => $canAssign($record))
                            ->dehydrated(fn (?User $record): bool => $canAssign($record)),
                    ]),
            ]);
    }
}
