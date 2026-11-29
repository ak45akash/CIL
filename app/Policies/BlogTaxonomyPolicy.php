<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Categories and tags: anyone who can write posts may manage them; deleting needs blog.delete. */
class BlogTaxonomyPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('blog.view');
    }

    public function view(User $actor, Model $model): bool
    {
        return $actor->can('blog.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('blog.create') || $actor->can('blog.update');
    }

    public function update(User $actor, Model $model): bool
    {
        return $actor->can('blog.update');
    }

    public function delete(User $actor, Model $model): bool
    {
        return $actor->can('blog.delete');
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }
}
