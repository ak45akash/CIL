<?php

namespace App\Policies;

use App\Models\Site\SitePage;
use App\Models\User;

/** Pages are fixed: staff edit drafts (pages.update) and make them live (pages.publish). */
class SitePagePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('pages.view');
    }

    public function view(User $actor, SitePage $page): bool
    {
        return $actor->can('pages.view');
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, SitePage $page): bool
    {
        return $actor->can('pages.update');
    }

    public function publish(User $actor, SitePage $page): bool
    {
        return $actor->can('pages.publish');
    }

    public function delete(User $actor, SitePage $page): bool
    {
        return false;
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }
}
