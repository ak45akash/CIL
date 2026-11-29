<?php

namespace App\Filament\Resources\SitePages\Pages;

use App\Actions\Pages\SitePageEditor;
use App\Filament\Resources\SitePages\SitePageResource;
use App\Models\Site\SitePage;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class EditSitePage extends EditRecord
{
    protected static string $resource = SitePageResource::class;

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

    public function getSubheading(): ?string
    {
        /** @var SitePage $page */
        $page = $this->getRecord();

        return $page->hasDraft()
            ? 'You are editing unpublished changes'.($page->draftAuthor ? " (last saved by {$page->draftAuthor->name}, " : ' (').$page->draft_updated_at?->diffForHumans().'). Visitors still see the published version.'
            : 'No unpublished changes. Saving creates a draft; visitors see nothing until it is published.';
    }

    /** The form edits the draft if there is one. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->getRecord()->editableContent();
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(SitePageEditor::class)->saveDraft(auth()->user(), $record, $data);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return $this->getRecord()->hasDraft() ? 'Draft saved. Preview it, then publish.' : 'No changes from the published page';
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Save draft');
    }

    protected function getFormActions(): array
    {
        return auth()->user()->can('update', $this->getRecord()) ? parent::getFormActions() : [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Preview draft')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->visible(fn (SitePage $record) => $record->hasDraft())
                ->url(fn (SitePage $record) => URL::temporarySignedRoute('pages.preview', now()->addHour(), ['page' => $record->key]))
                ->openUrlInNewTab(),
            Action::make('view_live')
                ->label('View live page')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (SitePage $record) => $record->url())
                ->openUrlInNewTab(),
            Action::make('discard')
                ->label('Discard draft')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('Your unpublished changes are deleted and the editor goes back to the live version.')
                ->visible(fn (SitePage $record) => $record->hasDraft() && auth()->user()->can('update', $record))
                ->action(function (SitePage $record) {
                    app(SitePageEditor::class)->discardDraft(auth()->user(), $record);
                    Notification::make()->success()->title('Draft discarded')->send();
                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $record]));
                }),
            Action::make('publish')
                ->label('Publish changes')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->requiresConfirmation()
                ->modalDescription('The draft becomes the live page immediately. Unsaved edits in the form are saved first.')
                ->visible(fn (SitePage $record) => auth()->user()->can('publish', $record))
                ->action(function (SitePage $record) {
                    if (auth()->user()->can('update', $record)) {
                        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    }

                    $fresh = $record->fresh();
                    if (! $fresh->hasDraft()) {
                        Notification::make()->info()->title('Nothing to publish: the page is already up to date')->send();

                        return;
                    }

                    app(SitePageEditor::class)->publish(auth()->user(), $fresh);
                    Notification::make()->success()->title('Page published')->send();
                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $record]));
                }),
        ];
    }
}
