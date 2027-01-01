<?php

namespace App\Filament\Resources\Users\Tables;

use App\Actions\Staff\RemoveStaffMember;
use App\Actions\Staff\SendStaffInvite;
use App\Actions\Staff\SetStaffActive;
use App\Exceptions\LastSuperAdminException;
use App\Filament\Support\AccessOptions;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->description(fn (User $record): ?string => $record->job_title)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')->searchable()->sortable()->copyable(),
                TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => AccessOptions::roleLabel($state)),
                TextColumn::make('staff_status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (User $record): string => $record->staffStatus())
                    ->color(fn (User $record): string => $record->staffStatusColor())
                    ->description(fn (User $record): ?string => $record->staffStatus() === 'Invited'
                        ? 'Invite sent, not signed in yet'
                        : null),
                TextColumn::make('last_login_at')->label('Last sign-in')->since()->sortable()
                    ->placeholder('Never'),
                TextColumn::make('created_at')->dateTime('d M Y')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('staff_status')
                    ->label('Status')
                    ->options([
                        'invited' => 'Invited (not signed in yet)',
                        'active' => 'Active (has signed in)',
                        'deactivated' => 'Deactivated',
                    ])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'invited' => $query->where('is_active', true)->whereNull('last_login_at'),
                        'active' => $query->where('is_active', true)->whereNotNull('last_login_at'),
                        'deactivated' => $query->where('is_active', false),
                        default => $query,
                    }),
                TernaryFilter::make('is_active')->label('Access enabled'),
                SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => AccessOptions::roleLabel($record->name))
                    ->multiple()
                    ->preload(),
                TrashedFilter::make()->label('Removed staff'),
            ])
            ->recordActions([
                EditAction::make(),
                self::resendInviteAction(),
                self::toggleActiveAction(),
                self::removeAction(),
                self::restoreAction(),
            ]);
    }

    /**
     * Resends the invite email with a fresh set-password link. Shown while
     * the staff member has never signed in, e.g. when the first link expired.
     */
    public static function resendInviteAction(): Action
    {
        return Action::make('resendInvite')
            ->label('Resend invite')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(fn (User $record): string => "Resend invite to {$record->name}?")
            ->modalDescription(fn (User $record): string => "A new invite email with a fresh set-password link will be sent to {$record->email}. Any earlier link will stop working.")
            ->visible(fn (User $record): bool => ! $record->trashed()
                && $record->is_active
                && ! $record->hasSignedIn()
                && (auth()->user()?->can('update', $record) ?? false))
            ->action(function (User $record): void {
                $sent = app(SendStaffInvite::class)->handle(auth()->user(), $record);

                if ($sent) {
                    Notification::make()->success()
                        ->title('Invite resent')
                        ->body("A new invite email has been sent to {$record->email}.")
                        ->send();
                } else {
                    Notification::make()->danger()
                        ->title('Invite could not be sent')
                        ->body('The email failed to send. Please try again in a few minutes.')
                        ->send();
                }
            });
    }

    public static function toggleActiveAction(): Action
    {
        return Action::make('toggleActive')
            ->label(fn (User $record): string => $record->is_active ? 'Deactivate' : 'Activate')
            ->icon(fn (User $record) => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
            ->color(fn (User $record): string => $record->is_active ? 'warning' : 'success')
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => $record->is_active
                ? "{$record->name} will be signed out and unable to sign in until reactivated."
                : "{$record->name} will be able to sign in again.")
            ->visible(fn (User $record): bool => ! $record->trashed() && (auth()->user()?->can('deactivate', $record) ?? false))
            ->action(function (User $record): void {
                try {
                    app(SetStaffActive::class)->handle(auth()->user(), $record, ! $record->is_active);
                    Notification::make()->success()->title($record->is_active ? 'Staff member activated' : 'Staff member deactivated')->send();
                } catch (LastSuperAdminException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function removeAction(): DeleteAction
    {
        return DeleteAction::make()
            ->label('Remove')
            ->modalHeading(fn (User $record): string => "Remove {$record->name}?")
            ->modalDescription('They lose access immediately. Their activity history is kept, and the account can be restored later.')
            ->using(function (User $record): bool {
                try {
                    app(RemoveStaffMember::class)->handle(auth()->user(), $record);

                    return true;
                } catch (LastSuperAdminException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return false;
                }
            });
    }

    public static function restoreAction(): RestoreAction
    {
        return RestoreAction::make();
    }
}
