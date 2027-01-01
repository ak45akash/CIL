<?php

namespace Tests\Feature\Blog;

use App\Enums\BlogPostStatus;
use App\Models\Blog\BlogPost;
use Database\Seeders\BlogImages2027Seeder;
use Database\Seeders\BlogPosts2027Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogPosts2027SeederTest extends TestCase
{
    use RefreshDatabase;

    private \App\Models\User $author;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->author = $this->staff(\App\Enums\StaffRole::SuperAdmin);
    }

    public function test_seeder_adds_five_published_and_five_draft_posts_idempotently(): void
    {
        // An older draft already exists and must be left exactly as it is.
        $old = new BlogPost;
        $old->forceFill([
            'title' => 'Old Draft', 'slug' => 'old-draft', 'excerpt' => 'Keep me',
            'body' => ['type' => 'doc', 'content' => []],
            'author_id' => $this->author->id, 'status' => BlogPostStatus::Draft, 'published_at' => null,
        ])->save();

        $this->seed(BlogPosts2027Seeder::class);
        $this->seed(BlogPosts2027Seeder::class);

        $this->assertSame(11, BlogPost::count(), '10 new posts plus the old draft, no duplicates on re-run');
        $this->assertSame(5, BlogPost::where('status', BlogPostStatus::Published)->count());
        $this->assertSame(6, BlogPost::where('status', BlogPostStatus::Draft)->count());
        $this->assertSame('Keep me', BlogPost::where('slug', 'old-draft')->value('excerpt'));

        foreach (BlogPost::where('slug', '!=', 'old-draft')->get() as $post) {
            $this->assertNotEmpty($post->seo_title, $post->slug);
            $this->assertNotEmpty($post->meta_description, $post->slug);
            $this->assertNotEmpty($post->excerpt, $post->slug);
            $body = json_encode($post->body);
            $this->assertStringContainsString('/reports-and-certifications', $body, $post->slug.' links to certificates');
            if ($post->status === BlogPostStatus::Published) {
                $this->assertNotNull($post->published_at);
                $this->assertTrue($post->published_at->isPast());
            } else {
                $this->assertNull($post->published_at);
            }
        }
    }

    public function test_blog_images_seeder_adds_hero_and_inline_images_and_keeps_drafts(): void
    {
        $this->seed(BlogPosts2027Seeder::class);
        $this->seed(BlogImages2027Seeder::class);
        $this->seed(BlogImages2027Seeder::class);

        $posts = BlogPost::with('featuredMedia')->get();
        $this->assertCount(10, $posts);
        $this->assertSame(5, $posts->where('status', BlogPostStatus::Published)->count());
        $this->assertSame(5, $posts->where('status', BlogPostStatus::Draft)->count());

        foreach ($posts as $post) {
            $this->assertNotNull($post->featuredMedia, $post->slug.' hero image');
            $this->assertNotEmpty($post->featuredMedia->alt_text, $post->slug.' hero alt text');
            $this->assertTrue($post->featuredMedia->is_public);
            $this->assertNotSame([], \App\Support\Blog\BlogContent::mediaIds($post->body), $post->slug.' inline image');
            $this->assertSame(1, substr_count(json_encode($post->body), 'library-image'), $post->slug.' inline image added once');
            $this->assertGreaterThanOrEqual(3, $post->reading_minutes, $post->slug.' has real length');
        }

        // A published article renders its hero and inline images.
        $published = $posts->firstWhere('status', BlogPostStatus::Published);
        $this->get('/blog/'.$published->slug)->assertOk()->assertSee('<img', false);
        $this->get('/blog')->assertOk()->assertSee('<img', false);
    }
}
