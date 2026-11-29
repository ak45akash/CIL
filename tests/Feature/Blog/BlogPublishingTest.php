<?php

namespace Tests\Feature\Blog;

use App\Actions\Blog\BlogPublisher;
use App\Enums\BlogPostState;
use App\Enums\BlogPostStatus;
use App\Enums\StaffRole;
use App\Models\Blog\BlogPost;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class BlogPublishingTest extends BlogTestCase
{
    public function test_states_and_visibility(): void
    {
        $draft = $this->makePost(['title' => 'Draft']);
        $live = $this->makePost(['title' => 'Live'], BlogPostStatus::Published);
        $scheduled = $this->makePost(['title' => 'Later'], BlogPostStatus::Published, now()->addDay());
        $archived = $this->makePost(['title' => 'Old'], BlogPostStatus::Archived, now()->subYear());

        $this->assertSame(BlogPostState::Draft, $draft->state());
        $this->assertSame(BlogPostState::Published, $live->state());
        $this->assertSame(BlogPostState::Scheduled, $scheduled->state());
        $this->assertSame(BlogPostState::Archived, $archived->state());
        $this->assertSame(['Live'], BlogPost::visible()->pluck('title')->all());

        $this->travel(2)->days();
        $this->assertEqualsCanonicalizing(['Live', 'Later'], BlogPost::visible()->pluck('title')->all(), 'scheduled posts go live without a cron job');
    }

    public function test_publish_schedule_unpublish_archive(): void
    {
        $post = $this->makePost();
        $publisher = app(BlogPublisher::class);

        $publisher->publish($this->admin, $post, now()->addHours(3));
        $this->assertSame(BlogPostState::Scheduled, $post->fresh()->state());

        $publisher->publish($this->admin, $post);
        $this->assertSame(BlogPostState::Published, $post->fresh()->state());

        $publisher->unpublish($this->admin, $post);
        $this->assertSame(BlogPostState::Draft, $post->fresh()->state());

        $publisher->archive($this->admin, $post);
        $this->assertSame(BlogPostState::Archived, $post->fresh()->state());

        foreach (['scheduled', 'published', 'unpublished', 'archived'] as $event) {
            $this->assertDatabaseHas('activity_log', ['log_name' => 'blog', 'event' => $event]);
        }
    }

    public function test_republishing_keeps_the_original_date(): void
    {
        $post = $this->makePost([], BlogPostStatus::Published, now()->subMonth()->startOfMinute());
        app(BlogPublisher::class)->publish($this->admin, $post);

        $this->assertTrue($post->fresh()->published_at->equalTo(now()->subMonth()->startOfMinute()));
    }

    public function test_empty_posts_cannot_be_published(): void
    {
        $post = $this->makePost(['body' => ['type' => 'doc', 'content' => [['type' => 'paragraph']]]]);

        $this->expectException(ValidationException::class);
        app(BlogPublisher::class)->publish($this->admin, $post);
    }

    public function test_publishing_needs_the_publish_permission(): void
    {
        $writer = $this->staff(StaffRole::Auditor);
        $writer->givePermissionTo(['blog.create', 'blog.update']);
        $post = $this->makePost();

        $this->assertTrue($writer->can('update', $post), 'can edit drafts');

        $live = $this->makePost([], BlogPostStatus::Published);
        $this->assertFalse($writer->can('update', $live), 'cannot change live posts without publish rights');

        $this->expectException(AuthorizationException::class);
        app(BlogPublisher::class)->publish($writer, $post);
    }

    public function test_slug_is_generated_and_old_slugs_redirect_after_publication(): void
    {
        $post = $this->makePost(['title' => 'Gold Karat Explained!', 'slug' => null], BlogPostStatus::Published);
        $this->assertSame('gold-karat-explained', $post->slug);

        $post->update(['slug' => 'what-is-karat']);

        $this->get('/blog/gold-karat-explained')->assertRedirect('/blog/what-is-karat')->assertStatus(301);
        $this->get('/blog/what-is-karat')->assertOk();

        $post->update(['slug' => 'gold-karat-explained']);
        $this->get('/blog/gold-karat-explained')->assertOk();
        $this->get('/blog/what-is-karat')->assertRedirect('/blog/gold-karat-explained');
    }

    public function test_draft_slug_changes_do_not_create_redirects(): void
    {
        $post = $this->makePost(['slug' => 'first']);
        $post->update(['slug' => 'second']);

        $this->assertDatabaseCount('blog_post_slug_redirects', 0);
    }
}
