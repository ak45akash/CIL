<?php

namespace App\Filament\Resources\BlogPosts\Pages;

use App\Actions\Blog\BlogPublisher;
use App\Enums\BlogPostState;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Models\Blog\BlogPost;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class EditBlogPost extends EditRecord
{
    protected static string $resource = BlogPostResource::class;

    /** Staff who can't edit (e.g. live post without publish rights) still get a read-only view. */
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
        abort_unless(auth()->user()->can('update', $record), 403);

        $record->fill($data);
        $record->updated_by = auth()->id();
        $record->save();

        return $record;
    }

    protected function getFormActions(): array
    {
        return auth()->user()->can('update', $this->getRecord()) ? parent::getFormActions() : [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Preview')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (BlogPost $record) => URL::temporarySignedRoute('blog.preview', now()->addHour(), ['post' => $record->id]))
                ->openUrlInNewTab()
                ->visible(fn (BlogPost $record) => ! $record->trashed()),
            Action::make('view_live')
                ->label('View on site')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (BlogPost $record) => $record->url())
                ->openUrlInNewTab()
                ->visible(fn (BlogPost $record) => $record->isPubliclyVisible()),
            $this->publishAction(),
            ActionGroup::make([
                Action::make('unpublish')
                    ->label('Unpublish (back to draft)')
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->requiresConfirmation()
                    ->modalDescription('The post disappears from the website until it is published again.')
                    ->visible(fn (BlogPost $record) => in_array($record->state(), [BlogPostState::Published, BlogPostState::Scheduled], true)
                        && auth()->user()->can('publish', $record))
                    ->action(fn (BlogPost $record) => $this->statusChange(fn () => app(BlogPublisher::class)->unpublish(auth()->user(), $record), 'Post unpublished')),
                Action::make('archive')
                    ->label('Archive')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->requiresConfirmation()
                    ->modalDescription('Archived posts are hidden from the website but kept for reference. You can publish them again later.')
                    ->visible(fn (BlogPost $record) => $record->state() !== BlogPostState::Archived && auth()->user()->can('publish', $record))
                    ->action(fn (BlogPost $record) => $this->statusChange(fn () => app(BlogPublisher::class)->archive(auth()->user(), $record), 'Post archived')),
                DeleteAction::make()
                    ->label('Delete')
                    ->modalDescription('The post is removed from the website and moved to “Deleted posts”, where it can be restored.'),
                RestoreAction::make(),
            ]),
        ];
    }

    private function publishAction(): Action
    {
        return Action::make('publish')
            ->label(fn (BlogPost $record) => match ($record->state()) {
                BlogPostState::Published => 'Change publish date',
                BlogPostState::Scheduled => 'Reschedule',
                default => 'Publish',
            })
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (BlogPost $record) => auth()->user()->can('publish', $record))
            ->modalHeading('Publish post')
            ->modalDescription('Unsaved changes in the form are saved first.')
            ->modalSubmitActionLabel('Confirm')
            ->schema([
                Radio::make('when')
                    ->options(['now' => 'Publish now', 'schedule' => 'Schedule for later', 'date' => 'Publish now with an earlier date (backdate)'])
                    ->default('now')
                    ->live()
                    ->required(),
                DateTimePicker::make('at')
                    ->label('Date and time')
                    ->seconds(false)
                    ->timezone(config('app.timezone'))
                    ->visible(fn (Get $get) => $get('when') !== 'now')
                    ->required(fn (Get $get) => $get('when') !== 'now')
                    ->after(fn (Get $get) => $get('when') === 'schedule' ? 'now' : null)
                    ->before(fn (Get $get) => $get('when') === 'date' ? 'now' : null),
            ])
            ->action(function (array $data, BlogPost $record) {
                $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                $at = $data['when'] === 'now' ? null : Carbon::parse($data['at']);
                $this->statusChange(
                    fn () => app(BlogPublisher::class)->publish(auth()->user(), $record->fresh(), $at),
                    $at?->isFuture() ? 'Scheduled for '.$at->format('d M Y, H:i') : 'Post published',
                );
            });
    }

    private function statusChange(\Closure $change, string $message): void
    {
        try {
            $change();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title('Not published')->body(implode(' ', $e->validator->errors()->all()))->send();

            return;
        }

        Notification::make()->success()->title($message)->send();
        $this->redirect(static::getResource()::getUrl('edit', ['record' => $this->getRecord()]));
    }
}
