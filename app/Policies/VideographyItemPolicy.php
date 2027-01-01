<?php

namespace App\Policies;

use App\Enums\VideographyStatus;
use App\Models\Videography\VideographyItem;
use App\Models\User;

class VideographyItemPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('videography.view');
    }

    public function view(User $actor, VideographyItem $item): bool
    {
        return $actor->can('videography.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('videography.create');
    }

    /** Changing a published video changes what the public sees, so it needs publish rights too. */
    public function update(User $actor, VideographyItem $item): bool
    {
        return $actor->can('videography.update')
            && ! $item->trashed()
            && ($item->status !== VideographyStatus::Published || $actor->can('videography.publish'));
    }

    public function publish(User $actor, VideographyItem $item): bool
    {
        return $actor->can('videography.publish') && ! $item->trashed();
    }

    /** Changing a code breaks links already shared; only unpublished, never-published videos may change it. */
    public function changeCode(User $actor, VideographyItem $item): bool
    {
        return $actor->can('videography.update') && ! $item->trashed() && $item->published_at === null;
    }

    public function import(User $actor): bool
    {
        return $actor->can('videography.import');
    }

    /** Managers without delete rights can request deletion; the record is unpublished for Admin review. */
    public function requestDelete(User $actor, VideographyItem $item): bool
    {
        return $actor->can('videography.request_delete') && ! $item->trashed();
    }

    public function delete(User $actor, VideographyItem $item): bool
    {
        return $actor->can('videography.delete');
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function restore(User $actor, VideographyItem $item): bool
    {
        return $actor->can('videography.delete');
    }

    public function restoreAny(User $actor): bool
    {
        return false;
    }

    /** Never: codes stay reserved so they are not reused. */
    public function forceDelete(User $actor, VideographyItem $item): bool
    {
        return false;
    }

    public function forceDeleteAny(User $actor): bool
    {
        return false;
    }
}
