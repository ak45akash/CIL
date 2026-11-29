<?php

namespace App\Actions\Media;

use App\Exceptions\MediaInUseException;
use App\Models\Media\MediaFile;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Trash (restorable), restore, and permanent deletion. Files that are used
 * anywhere cannot be trashed or deleted until they are removed from that content.
 */
class TrashMediaFile
{
    public function trash(User $actor, MediaFile $media): void
    {
        if ($actor->cannot('delete', $media)) {
            throw new AuthorizationException;
        }

        $this->assertNotInUse($media);
        $media->delete();
    }

    public function restore(User $actor, MediaFile $media): void
    {
        if ($actor->cannot('restore', $media)) {
            throw new AuthorizationException;
        }

        $media->restore();
    }

    /** Permanently remove the original, derivatives and previous versions. Cannot be undone. */
    public function purge(User $actor, MediaFile $media): void
    {
        if ($actor->cannot('forceDelete', $media)) {
            throw new AuthorizationException;
        }

        if (! $media->trashed()) {
            throw new MediaInUseException('Move the file to the trash before deleting it permanently.');
        }

        $this->assertNotInUse($media);

        $paths = [$media->path, ...$media->derivatives()->pluck('path'), ...$media->versions()->pluck('path')];
        $disk = $media->disk;
        $summary = ['title' => $media->title, 'original_filename' => $media->original_filename, 'sha256' => $media->sha256];

        DB::transaction(function () use ($media, $summary) {
            activity('media')->event('purged')->withProperties($summary)->log('File permanently deleted');
            $media->forceDelete();
        });

        Storage::disk($disk)->delete($paths);
    }

    private function assertNotInUse(MediaFile $media): void
    {
        $usage = $media->usageReport();

        if ($media->usages()->exists()) {
            $where = $usage->pluck('label')->take(3)->implode(', ') ?: 'other content';
            throw new MediaInUseException("This file is used in {$where}. Remove it there first.");
        }
    }
}
