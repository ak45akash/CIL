<?php

namespace App\Filament\Resources\VideographyItems\Pages;

use App\Actions\Videography\VideographyManager;
use App\Enums\VideographyStatus;
use App\Exceptions\VideoCodeException;
use App\Filament\Resources\VideographyItems\Schemas\VideographyItemForm;
use App\Filament\Resources\VideographyItems\VideographyItemResource;
use App\Models\Videography\VideographyItem;
use App\Support\Records\RecordLookup;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditVideographyItem extends EditRecord
{
    protected static string $resource = VideographyItemResource::class;

    public function getTitle(): string
    {
        return 'Video '.$this->getRecord()->video_code;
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
        return app(VideographyManager::class)->update(auth()->user(), $record, $data);
    }

    protected function getFormActions(): array
    {
        return auth()->user()->can('update', $this->getRecord()) ? parent::getFormActions() : [];
    }

    protected function getHeaderActions(): array
    {
        $manager = app(VideographyManager::class);

        return [
            Action::make('viewPublic')
                ->label('View public page')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (VideographyItem $record) => RecordLookup::videoUrl($record), shouldOpenInNewTab: true)
                ->visible(fn (VideographyItem $record) => $record->isPubliclyVisible() && RecordLookup::isLive()),
            Action::make('publish')
                ->label('Publish')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->requiresConfirmation()
                ->modalDescription('The video becomes findable by its code. Unsaved edits are saved first.')
                ->visible(fn (VideographyItem $record) => $record->status !== VideographyStatus::Published && auth()->user()->can('publish', $record))
                ->action(function (VideographyItem $record) use ($manager) {
                    if (auth()->user()->can('update', $record)) {
                        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    }
                    $this->run(fn () => $manager->publish(auth()->user(), $record->fresh()), 'Video published');
                }),
            ActionGroup::make([
                Action::make('unpublish')
                    ->label('Unpublish (back to draft)')
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->requiresConfirmation()
                    ->visible(fn (VideographyItem $record) => $record->status === VideographyStatus::Published && auth()->user()->can('publish', $record))
                    ->action(fn (VideographyItem $record) => $this->run(fn () => $manager->unpublish(auth()->user(), $record), 'Video unpublished')),
                Action::make('archive')
                    ->label('Archive')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->requiresConfirmation()
                    ->visible(fn (VideographyItem $record) => $record->status !== VideographyStatus::Archived && auth()->user()->can('publish', $record))
                    ->action(fn (VideographyItem $record) => $this->run(fn () => $manager->archive(auth()->user(), $record), 'Video archived')),
                Action::make('changeCode')
                    ->label('Change code')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn (VideographyItem $record) => auth()->user()->can('changeCode', $record))
                    ->modalDescription('Only possible before the video is first published, so no shared links break.')
                    ->schema([TextInput::make('code')->label('New video code')->required()->maxLength(191)->rule(VideographyItemForm::codeRule())])
                    ->action(function (VideographyItem $record, array $data) use ($manager) {
                        $code = \App\Support\Videography\VideoCode::normalise($data['code']);
                        $this->run(fn () => $manager->changeCode(auth()->user(), $record, $code), "Code changed to {$code}", redirectTo: $code);
                    }),
                DeleteAction::make()->modalDescription('The video is hidden everywhere and moved to “Deleted”, where it can be restored. Its code is never reused.'),
                Action::make('requestDelete')
                    ->label('Delete')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (VideographyItem $record) => ! $record->trashed() && ! $record->deletionRequested()
                        && auth()->user()->cannot('delete', $record) && auth()->user()->can('requestDelete', $record))
                    ->modalHeading(fn (VideographyItem $record) => "Are you sure you want to delete this video ({$record->video_code})?")
                    ->modalDescription('You cannot delete videos directly. This will unpublish the video at once and send it to an Admin, who will delete it or publish it again.')
                    ->action(fn (VideographyItem $record) => $this->run(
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
        } catch (VideoCodeException|AuthorizationException $e) {
            Notification::make()->danger()->title('Not done')->body($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($message)->send();
        $this->redirect(VideographyItemResource::getUrl('edit', ['record' => $redirectTo ?? $this->getRecord()->video_code]));
    }
}
