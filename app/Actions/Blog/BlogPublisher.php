<?php

namespace App\Actions\Blog;

use App\Enums\BlogPostStatus;
use App\Models\Blog\BlogPost;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Status changes for blog posts. Scheduling needs no cron: a post published
 * with a future date simply becomes visible when that time arrives.
 */
class BlogPublisher
{
    /** Publish now, or schedule when $at is in the future. */
    public function publish(User $actor, BlogPost $post, ?CarbonInterface $at = null): BlogPost
    {
        $this->authorize($actor, $post);
        $this->assertPublishable($post);

        $wasLive = $post->isPubliclyVisible();
        $post->status = BlogPostStatus::Published;
        $post->published_at = $at ?? ($wasLive ? $post->published_at : now());
        $post->updated_by = $actor->id;
        $post->save();

        activity('blog')->performedOn($post)->causedBy($actor)
            ->event($post->published_at->isFuture() ? 'scheduled' : 'published')
            ->withProperties(['published_at' => $post->published_at->toIso8601String()])
            ->log($post->published_at->isFuture() ? 'Post scheduled' : 'Post published');

        return $post;
    }

    public function unpublish(User $actor, BlogPost $post): BlogPost
    {
        return $this->setStatus($actor, $post, BlogPostStatus::Draft, 'unpublished', 'Post unpublished (back to draft)');
    }

    public function archive(User $actor, BlogPost $post): BlogPost
    {
        return $this->setStatus($actor, $post, BlogPostStatus::Archived, 'archived', 'Post archived');
    }

    private function setStatus(User $actor, BlogPost $post, BlogPostStatus $status, string $event, string $message): BlogPost
    {
        $this->authorize($actor, $post);

        $post->status = $status;
        $post->updated_by = $actor->id;
        $post->save();

        activity('blog')->performedOn($post)->causedBy($actor)->event($event)->log($message);

        return $post;
    }

    private function authorize(User $actor, BlogPost $post): void
    {
        if ($actor->cannot('publish', $post)) {
            throw new AuthorizationException('You do not have permission to publish blog posts.');
        }
    }

    /** Minimum content a public post needs. */
    private function assertPublishable(BlogPost $post): void
    {
        $errors = [];

        if (blank($post->title)) {
            $errors['title'] = 'Add a title before publishing.';
        }

        if (blank(\App\Support\Blog\BlogContent::text($post->body)) && blank(\App\Support\Blog\BlogContent::mediaIds($post->body))) {
            $errors['body'] = 'Add some content before publishing.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
