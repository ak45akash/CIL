<?php

namespace App\Filament\Resources\MediaFiles\Actions;

use App\Actions\Media\TrashMediaFile;
use App\Exceptions\MediaInUseException;
use App\Models\Media\MediaFile;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Trash / restore / permanent delete, all routed through TrashMediaFile. */
final class MediaRecordActions
{
    public static function trash(): Action
    {
        return Action::make('trash')
            ->label('Move to trash')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (MediaFile $record) => "Move “{$record->title}” to the trash?")
            ->modalDescription(fn (MediaFile $record) => $record->isInUse()
                ? 'This file is used on the website and cannot be removed until it is taken out of that content.'
                : 'It will stop being available on the website. You can restore it from the trash.')
            ->modalSubmitAction(fn (Action $action, MediaFile $record) => $action->disabled($record->isInUse()))
            ->visible(fn (MediaFile $record) => ! $record->trashed() && (auth()->user()?->can('delete', $record) ?? false))
            ->action(function (MediaFile $record, Action $action) {
                try {
                    app(TrashMediaFile::class)->trash(auth()->user(), $record);
                    Notification::make()->success()->title('Moved to trash')->send();
                } catch (MediaInUseException $e) {
                    Notification::make()->danger()->title('File is in use')->body($e->getMessage())->send();
                    $action->halt();
                }
            });
    }

    public static function restore(): Action
    {
        return Action::make('restore')
            ->label('Restore')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (MediaFile $record) => $record->trashed() && (auth()->user()?->can('restore', $record) ?? false))
            ->action(function (MediaFile $record) {
                app(TrashMediaFile::class)->restore(auth()->user(), $record);
                Notification::make()->success()->title('File restored')->send();
            });
    }

    public static function purge(): Action
    {
        return Action::make('purge')
            ->label('Delete permanently')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (MediaFile $record) => "Permanently delete “{$record->title}”?")
            ->modalDescription('The original, all resized copies and earlier versions are erased. This cannot be undone.')
            ->modalSubmitActionLabel('Delete permanently')
            ->visible(fn (MediaFile $record) => $record->trashed() && (auth()->user()?->can('forceDelete', $record) ?? false))
            ->action(function (MediaFile $record, Action $action) {
                try {
                    app(TrashMediaFile::class)->purge(auth()->user(), $record);
                    Notification::make()->success()->title('File permanently deleted')->send();
                } catch (MediaInUseException $e) {
                    Notification::make()->danger()->title('Cannot delete')->body($e->getMessage())->send();
                    $action->halt();
                }
            });
    }
}
