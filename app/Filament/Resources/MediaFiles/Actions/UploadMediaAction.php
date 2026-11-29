<?php

namespace App\Filament\Resources\MediaFiles\Actions;

use App\Actions\Media\StoreMediaFile;
use App\Exceptions\DuplicateMediaException;
use App\Exceptions\MediaRejectedException;
use App\Models\Media\MediaFile;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class UploadMediaAction
{
    public static function make(): Action
    {
        return Action::make('upload')
            ->label('Upload files')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->modalHeading('Upload to the media library')
            ->modalSubmitActionLabel('Upload')
            ->modalWidth('2xl')
            ->authorize(fn () => auth()->user()?->can('create', MediaFile::class))
            ->schema([
                MediaUploadFields::file(),
                MediaUploadFields::folder(),
                MediaUploadFields::visibility(),
                MediaUploadFields::allowDuplicates(),
            ])
            ->action(function (array $data): void {
                $result = self::ingest(
                    files: $data['files'] ?? [],
                    attributes: [
                        'folder_id' => $data['folder_id'] ?? null,
                        'is_public' => match ($data['visibility'] ?? 'default') {
                            'public' => true,
                            'private' => false,
                            default => null,
                        },
                    ],
                    allowDuplicates: (bool) ($data['allow_duplicates'] ?? false),
                );

                self::notify($result);
            });
    }

    /**
     * @param  iterable<TemporaryUploadedFile>  $files
     * @return array{stored: list<MediaFile>, skipped: list<string>, failed: list<string>}
     */
    public static function ingest(iterable $files, array $attributes = [], bool $allowDuplicates = false): array
    {
        $result = ['stored' => [], 'skipped' => [], 'failed' => []];
        $store = app(StoreMediaFile::class);

        foreach ($files as $file) {
            $name = $file->getClientOriginalName();

            try {
                $result['stored'][] = $store->handle(auth()->user(), $file->getRealPath(), $name, array_filter($attributes, fn ($v) => $v !== null), $allowDuplicates);
            } catch (DuplicateMediaException $e) {
                $result['skipped'][] = "{$name}: already in the library as “{$e->existing->title}”";
            } catch (MediaRejectedException $e) {
                $result['failed'][] = "{$name}: {$e->getMessage()}";
            } finally {
                @unlink($file->getRealPath());
            }
        }

        return $result;
    }

    public static function notify(array $result): void
    {
        $stored = count($result['stored']);
        $problems = [...$result['skipped'], ...$result['failed']];

        Notification::make()
            ->title($stored === 1 ? '1 file uploaded' : "{$stored} files uploaded")
            ->body($problems ? implode("\n", $problems) : null)
            ->{$result['failed'] ? 'warning' : ($stored ? 'success' : 'info')}()
            ->persistent($problems !== [])
            ->send();
    }
}
