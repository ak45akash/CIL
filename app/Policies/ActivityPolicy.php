<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/** The activity log is read-only for everyone, including Super Admins. */
class ActivityPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('activity.view');
    }

    public function view(User $actor, Activity $activity): bool
    {
        return $actor->can('activity.view');
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, Activity $activity): bool
    {
        return false;
    }

    public function delete(User $actor, Activity $activity): bool
    {
        return false;
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }
}
