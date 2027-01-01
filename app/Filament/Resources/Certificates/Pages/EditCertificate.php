<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Actions\Certificates\CertificateManager;
use App\Enums\CertificateStatus;
use App\Exceptions\CertificateCodeException;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\Certificates\Certificate;
use App\Support\Certificates\CertificateCode;
use App\Support\Records\RecordLookup;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditCertificate extends EditRecord
{
    protected static string $resource = CertificateResource::class;

    public function getTitle(): string
    {
        return 'Certificate '.$this->getRecord()->code;
    }

    protected function authorizeAccess(): void
    {
        abort_unless(static::getResource()::canView($this->getRecord()), 403);
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if (! auth()->user()->can('update', $this->getRecord())) {
            $this->form->disabled();
        }
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(CertificateManager::class)->update(auth()->user(), $record, $data);
    }

    protected function getFormActions(): array
    {
        return auth()->user()->can('update', $this->getRecord()) ? parent::getFormActions() : [];
    }

    protected function getHeaderActions(): array
    {
        $manager = app(CertificateManager::class);

        return [
            Action::make('viewPublic')
                ->label('View public page')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (Certificate $record) => RecordLookup::certificateUrl($record), shouldOpenInNewTab: true)
                ->visible(fn (Certificate $record) => $record->isPubliclyVisible() && RecordLookup::isLive()),
            Action::make('publish')
                ->label('Publish')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->requiresConfirmation()
                ->modalDescription('The certificate becomes findable by its code. Unsaved edits are saved first.')
                ->visible(fn (Certificate $record) => $record->status !== CertificateStatus::Published && auth()->user()->can('publish', $record))
                ->action(function (Certificate $record) use ($manager) {
                    if (auth()->user()->can('update', $record)) {
                        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    }
                    $this->run(fn () => $manager->publish(auth()->user(), $record->fresh()), 'Certificate published');
                }),
            ActionGroup::make([
                Action::make('unpublish')
                    ->label('Unpublish (back to draft)')
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->requiresConfirmation()
                    ->modalDescription('Anyone checking this code will see “No data found. Please check your certificate / report / video code.”')
                    ->visible(fn (Certificate $record) => $record->status === CertificateStatus::Published && auth()->user()->can('publish', $record))
                    ->action(fn (Certificate $record) => $this->run(fn () => $manager->unpublish(auth()->user(), $record), 'Certificate unpublished')),
                Action::make('archive')
                    ->label('Archive')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->requiresConfirmation()
                    ->visible(fn (Certificate $record) => $record->status !== CertificateStatus::Archived && auth()->user()->can('publish', $record))
                    ->action(fn (Certificate $record) => $this->run(fn () => $manager->archive(auth()->user(), $record), 'Certificate archived')),
                Action::make('changeCode')
                    ->label('Change code')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn (Certificate $record) => auth()->user()->can('changeCode', $record))
                    ->modalHeading('Change certificate code')
                    ->modalDescription('The current code keeps working (it redirects to this certificate), so printed QR codes stay valid.')
                    ->schema([
                        TextInput::make('code')->label('New code')->required()->maxLength(191)
                            ->rule(fn () => function ($attribute, $value, $fail) {
                                if (CertificateCode::isTaken((string) $value)) {
                                    $fail('This code is already used.');
                                }
                            }),
                        TextInput::make('reason')->required()->maxLength(255)->placeholder('e.g. Typo in the original code'),
                    ])
                    ->action(fn (Certificate $record, array $data) => $this->run(
                        fn () => $manager->changeCode(auth()->user(), $record, $data['code'], $data['reason']),
                        'Code changed to '.$data['code'],
                        redirectTo: $data['code'],
                    )),
                DeleteAction::make()->modalDescription('The certificate is hidden everywhere and moved to “Deleted”, where it can be restored. Its code is never reused.'),
                Action::make('requestDelete')
                    ->label('Delete')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Certificate $record) => ! $record->trashed() && ! $record->deletionRequested()
                        && auth()->user()->cannot('delete', $record) && auth()->user()->can('requestDelete', $record))
                    ->modalHeading(fn (Certificate $record) => "Are you sure you want to delete this certificate ({$record->code})?")
                    ->modalDescription('You cannot delete certificates directly. This will unpublish the certificate at once and send it to an Admin, who will delete it or publish it again.')
                    ->action(fn (Certificate $record) => $this->run(
                        fn () => $manager->requestDeletion(auth()->user(), $record),
                        'Deletion requested — unpublished for Admin review',
                    )),
                RestoreAction::make(),
            ]),
        ];
    }

    private function run(\Closure $change, string $message, ?string $redirectTo = null): void
    {
        try {
            $change();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title('Not done')->body(implode(' ', $e->validator->errors()->all()))->send();

            return;
        } catch (CertificateCodeException $e) {
            Notification::make()->danger()->title('Not done')->body($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($message)->send();
        $this->redirect(CertificateResource::getUrl('edit', ['record' => $redirectTo ?? $this->getRecord()->code]));
    }
}
