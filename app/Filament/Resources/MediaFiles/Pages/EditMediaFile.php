<?php

namespace App\Filament\Resources\MediaFiles\Pages;

use App\Actions\Media\ReplaceMediaFile;
use App\Exceptions\MediaRejectedException;
use App\Filament\Resources\MediaFiles\Actions\MediaRecordActions;
use App\Filament\Resources\MediaFiles\Actions\MediaUploadFields;
use App\Filament\Resources\MediaFiles\MediaFileResource;
use App\Jobs\ProcessMediaFile;
use App\Models\Media\MediaFile;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;

class EditMediaFile extends EditRecord
{
    protected static string $resource = MediaFileResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->title;
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->replaceAction(),
            Action::make('download')
                ->label('Download original')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->url(fn (MediaFile $record) => route('media.download', $record->uuid)),
            ActionGroup::make([
                Action::make('reprocess')
                    ->label('Rebuild web copies')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (MediaFile $record) => ! $record->isPdf() && (auth()->user()?->can('update', $record) ?? false))
                    ->action(function (MediaFile $record) {
                        ProcessMediaFile::run($record);
                        $record->refresh();
                        Notification::make()->title('Processing: '.$record->processing_status->label())->send();
                    }),
                MediaRecordActions::trash()->after(fn () => $this->redirect(MediaFileResource::getUrl())),
                MediaRecordActions::restore(),
                MediaRecordActions::purge()->after(fn () => $this->redirect(MediaFileResource::getUrl())),
            ]),
        ];
    }

    private function replaceAction(): Action
    {
        return Action::make('replace')
            ->label('Replace file')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('gray')
            ->visible(fn (MediaFile $record) => auth()->user()?->can('replace', $record) ?? false)
            ->modalHeading('Replace this file')
            ->modalSubmitActionLabel('Replace')
            ->schema(fn (MediaFile $record) => [
                Text::make(function () use ($record) {
                    $usage = $record->usageReport();
                    $published = $usage->where('published', true)->count();

                    return match (true) {
                        $published > 0 => "Warning: this file is used in {$published} published ".str('item')->plural($published).'. Visitors will see the new file immediately.',
                        $usage->isNotEmpty() => "This file is used in {$usage->count()} unpublished ".str('item')->plural($usage->count()).'.',
                        default => 'This file is not used anywhere yet.',
                    }.' The current original is kept as an earlier version.';
                })->color(fn () => $record->usageReport()->contains('published', true) ? 'warning' : 'gray'),
                MediaUploadFields::file('file', multiple: false, kinds: [$record->kind]),
            ])
            ->action(function (array $data, MediaFile $record, Action $action) {
                $file = is_array($data['file']) ? reset($data['file']) : $data['file'];

                try {
                    app(ReplaceMediaFile::class)->handle(auth()->user(), $record, $file->getRealPath(), $file->getClientOriginalName());
                    Notification::make()->success()->title('File replaced')->send();
                    $this->redirect(MediaFileResource::getUrl('edit', ['record' => $record]));
                } catch (MediaRejectedException $e) {
                    Notification::make()->danger()->title('Not replaced')->body($e->getMessage())->send();
                    $action->halt();
                } finally {
                    @unlink($file->getRealPath());
                }
            });
    }

    protected function getFormActions(): array
    {
        return auth()->user()?->can('update', $this->getRecord()) ? parent::getFormActions() : [];
    }
}
