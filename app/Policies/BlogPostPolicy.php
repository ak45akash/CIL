<?php

namespace App\Policies;

use App\Enums\BlogPostStatus;
use App\Models\Blog\BlogPost;
use App\Models\User;

/**
 * Editing live (published or scheduled) posts changes what visitors see,
 * so it requires the publish permission as well as update.
 */
class BlogPostPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('blog.view');
    }

    public function view(User $actor, BlogPost $post): bool
    {
        return $actor->can('blog.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('blog.create');
    }

    public function update(User $actor, BlogPost $post): bool
    {
        return $actor->can('blog.update')
            && ! $post->trashed()
            && ($post->status !== BlogPostStatus::Published || $actor->can('blog.publish'));
    }

    public function publish(User $actor, BlogPost $post): bool
    {
        return $actor->can('blog.publish') && ! $post->trashed();
    }

    public function delete(User $actor, BlogPost $post): bool
    {
        return $actor->can('blog.delete');
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function restore(User $actor, BlogPost $post): bool
    {
        return $actor->can('blog.delete');
    }

    public function restoreAny(User $actor): bool
    {
        return false;
    }

    public function forceDelete(User $actor, BlogPost $post): bool
    {
        return false;
    }

    public function forceDeleteAny(User $actor): bool
    {
        return false;
    }
}
