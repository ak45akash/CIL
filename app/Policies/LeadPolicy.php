<?php

namespace App\Policies;

use App\Models\Crm\Lead;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('leads.view');
    }

    public function view(User $actor, Lead $lead): bool
    {
        return $actor->can('leads.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('leads.create');
    }

    public function update(User $actor, Lead $lead): bool
    {
        return $actor->can('leads.update') && ! $lead->trashed();
    }

    public function delete(User $actor, Lead $lead): bool
    {
        return $actor->can('leads.delete');
    }

    public function deleteAny(User $actor): bool
    {
        return $actor->can('leads.delete');
    }

    public function restore(User $actor, Lead $lead): bool
    {
        return $actor->can('leads.delete');
    }

    public function forceDelete(User $actor, Lead $lead): bool
    {
        return false;
    }
}
