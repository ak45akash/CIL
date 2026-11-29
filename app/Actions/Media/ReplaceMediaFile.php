<?php

namespace App\Actions\Media;

use App\Enums\MediaProcessingStatus;
use App\Exceptions\MediaRejectedException;
use App\Jobs\ProcessMediaFile;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Support\Media\MediaInspector;
use App\Support\Media\MediaPaths;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Swaps the file behind an existing media item, keeping its ID, URL and every
 * place it is used. The previous original is kept as a version, never deleted.
 */
class ReplaceMediaFile
{
    public function __construct(private StoreMediaFile $store, private MediaInspector $inspector) {}

    public function handle(User $actor, MediaFile $media, string $localPath, string $originalName): MediaFile
    {
        if ($actor->cannot('replace', $media)) {
            throw new AuthorizationException;
        }

        [$kind, $mime, $extension, $size] = $this->store->validate($localPath);

        if ($kind !== $media->kind) {
            throw new MediaRejectedException("A {$media->kind->label()} can only be replaced with another {$media->kind->label()}.");
        }

        $sha256 = $this->inspector->sha256($localPath);
        if ($sha256 === $media->sha256) {
            throw new MediaRejectedException('This is the same file that is already stored.');
        }

        $storage = Storage::disk($media->disk);
        $newPath = MediaPaths::original($media->uuid.'-'.substr($sha256, 0, 8), $extension);
        $versionPath = MediaPaths::version($media->uuid, $media->extension);
        $usage = $media->usageReport();

        $this->store->writeOriginal($media->disk, $newPath, $localPath, $sha256);
        $storage->copy($media->path, $versionPath);

        try {
            DB::transaction(function () use ($actor, $media, $versionPath, $newPath, $originalName, $mime, $extension, $size, $sha256, $kind, $localPath, $usage) {
                $media->versions()->create([
                    'disk' => $media->disk,
                    'path' => $versionPath,
                    'original_filename' => $media->original_filename,
                    'mime_type' => $media->mime_type,
                    'size_bytes' => $media->size_bytes,
                    'sha256' => $media->sha256,
                    'replaced_by' => $actor->id,
                    'replaced_at' => now(),
                ]);

                $oldPath = $media->path;
                $dimensions = $kind->value === 'image' ? $this->inspector->imageDimensions($localPath) : null;

                $media->forceFill([
                    'path' => $newPath,
                    'original_filename' => mb_substr(basename($originalName), 0, 255),
                    'mime_type' => $mime,
                    'extension' => $extension,
                    'size_bytes' => $size,
                    'sha256' => $sha256,
                    'width' => $dimensions['width'] ?? null,
                    'height' => $dimensions['height'] ?? null,
                    'duration_seconds' => null,
                    'processing_status' => MediaProcessingStatus::Pending,
                    'processing_error' => null,
                ])->save();

                activity('media')->performedOn($media)->event('replaced')
                    ->withProperties([
                        'used_in' => $usage->count(),
                        'used_in_published' => $usage->where('published', true)->count(),
                    ])
                    ->log('File replaced');

                DB::afterCommit(fn () => Storage::disk($media->disk)->delete($oldPath));
            });
        } catch (\Throwable $e) {
            $storage->delete([$newPath, $versionPath]);
            throw $e;
        }

        ProcessMediaFile::run($media);

        return $media->fresh();
    }
}
