<?php

namespace App\Policies;

use App\Models\Media\MediaFile;
use App\Models\User;

class MediaFilePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('media.view');
    }

    public function view(User $actor, MediaFile $media): bool
    {
        return $actor->can('media.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('media.upload');
    }

    public function update(User $actor, MediaFile $media): bool
    {
        return $actor->can('media.update');
    }

    public function replace(User $actor, MediaFile $media): bool
    {
        return $actor->can('media.delete') && ! $media->trashed();
    }

    public function delete(User $actor, MediaFile $media): bool
    {
        return $actor->can('media.delete');
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function restore(User $actor, MediaFile $media): bool
    {
        return $actor->can('media.delete');
    }

    public function restoreAny(User $actor): bool
    {
        return false;
    }

    public function forceDelete(User $actor, MediaFile $media): bool
    {
        return $actor->can('media.delete');
    }

    public function forceDeleteAny(User $actor): bool
    {
        return false;
    }
}
