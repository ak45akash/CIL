<?php

namespace App\Policies;

use App\Models\Crm\LeadComment;
use App\Models\User;

class LeadCommentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('leads.view');
    }

    public function view(User $actor, LeadComment $comment): bool
    {
        return $actor->can('leads.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('leads.update');
    }

    public function update(User $actor, LeadComment $comment): bool
    {
        return $actor->can('leads.update') && $comment->user_id === $actor->id;
    }

    public function delete(User $actor, LeadComment $comment): bool
    {
        return $actor->can('leads.delete')
            || ($actor->can('leads.update') && $comment->user_id === $actor->id);
    }
}
