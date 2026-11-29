<?php

namespace App\Policies;

use App\Models\Videography\VideographyField;
use App\Models\User;

/** The list of product fields (and which are public) is a site setting: Super Admin only. */
class VideographyFieldPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('videography.view');
    }

    public function view(User $actor, VideographyField $field): bool
    {
        return $actor->can('videography.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('system.settings');
    }

    public function update(User $actor, VideographyField $field): bool
    {
        return $actor->can('system.settings');
    }

    public function delete(User $actor, VideographyField $field): bool
    {
        return false; // deactivate instead, so existing video data keeps its meaning
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function reorder(User $actor): bool
    {
        return $actor->can('system.settings');
    }
}
