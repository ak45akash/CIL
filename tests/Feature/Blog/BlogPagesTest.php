<?php

namespace Tests\Feature\Blog;

use App\Enums\BlogPostStatus;
use App\Enums\StaffRole;
use App\Filament\Resources\BlogPosts\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPosts\Pages\EditBlogPost;
use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\Blog\BlogTag;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

class BlogPagesTest extends BlogTestCase
{
    public function test_listing_shows_only_live_posts(): void
    {
        $this->makePost(['title' => 'Live article'], BlogPostStatus::Published);
        $this->makePost(['title' => 'Secret draft']);
        $this->makePost(['title' => 'Future article'], BlogPostStatus::Published, now()->addWeek());

        $this->get('/blog')->assertOk()->assertSee('Live article')->assertDontSee('Secret draft')->assertDontSee('Future article');
    }

    public function test_unpublished_posts_are_not_found(): void
    {
        $draft = $this->makePost(['slug' => 'draft-post']);
        $scheduled = $this->makePost(['slug' => 'scheduled-post'], BlogPostStatus::Published, now()->addDay());
        $archived = $this->makePost(['slug' => 'archived-post'], BlogPostStatus::Archived, now()->subMonth());
        $deleted = $this->makePost(['slug' => 'deleted-post'], BlogPostStatus::Published);
        $deleted->delete();

        foreach (['draft-post', 'scheduled-post', 'archived-post', 'deleted-post'] as $slug) {
            $this->get("/blog/{$slug}")->assertNotFound();
        }
    }

    public function test_article_page_has_seo_and_sharing_metadata(): void
    {
        $image = $this->upload($this->png(1600, 900), attributes: ['alt_text' => 'Solitaire ring']);
        $post = $this->makePost([
            'slug' => 'clarity-guide',
            'seo_title' => 'Diamond clarity guide',
            'meta_description' => 'How clarity grades work.',
            'featured_media_id' => $image->id,
        ], BlogPostStatus::Published);

        $this->get('/blog/clarity-guide')
            ->assertOk()
            ->assertSee('<title>Diamond clarity guide | CIL India</title>', false)
            ->assertSee('<meta name="description" content="How clarity grades work.">', false)
            ->assertSee('<link rel="canonical" href="'.url('/blog/clarity-guide').'">', false)
            ->assertSee('property="og:type" content="article"', false)
            ->assertSee($image->uuid)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertDontSee('noindex');
    }

    public function test_category_tag_and_feed(): void
    {
        $category = BlogCategory::create(['name' => 'Education', 'slug' => 'education']);
        $tag = BlogTag::create(['name' => 'Gold', 'slug' => 'gold']);
        $post = $this->makePost(['title' => 'Karat explained'], BlogPostStatus::Published);
        $post->categories()->attach($category);
        $post->tags()->attach($tag);
        $this->makePost(['title' => 'Uncategorised'], BlogPostStatus::Published);

        $this->get('/blog/category/education')->assertOk()->assertSee('Karat explained')->assertDontSee('Uncategorised');
        $this->get('/blog/tag/gold')->assertOk()->assertSee('Karat explained')->assertSee('noindex', false);

        $feed = $this->get('/blog/feed')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $this->assertNotFalse(simplexml_load_string($feed->getContent()), 'feed must be valid XML');
        $this->assertStringContainsString('Karat explained', $feed->getContent());
    }

    public function test_preview_requires_signature_and_permission(): void
    {
        $draft = $this->makePost(['title' => 'Work in progress']);
        $signed = URL::temporarySignedRoute('blog.preview', now()->addHour(), ['post' => $draft->id]);

        $this->get($signed)->assertRedirect('/admin/login');

        $mediaManager = $this->staff(StaffRole::MediaManager);
        $this->actingAs($mediaManager)->get($signed)->assertForbidden();

        $editor = $this->staff(StaffRole::BlogEditor);
        $this->actingAs($editor)->get(route('blog.preview', $draft->id))->assertForbidden(); // unsigned
        $this->actingAs($editor)->get($signed)
            ->assertOk()
            ->assertSee('Work in progress')
            ->assertSee('Preview: Draft')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_admin_creates_a_draft_and_publishes_it(): void
    {
        $editor = $this->staff(StaffRole::BlogEditor);
        $this->actingAs($editor);

        Livewire::test(CreateBlogPost::class)
            ->fillForm([
                'title' => 'Caring for your jewellery',
                'slug' => 'caring-for-your-jewellery',
                'author_id' => $editor->id,
                // One JSON string, as the browser editor sends it (Livewire's test helper would
                // otherwise set the nested array key by key).
                'body' => json_encode($this->doc($this->paragraph('Store pieces separately.'))),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = BlogPost::where('slug', 'caring-for-your-jewellery')->firstOrFail();
        $this->assertSame(BlogPostStatus::Draft, $post->status);
        $this->assertStringContainsString('Store pieces separately.', \App\Support\Blog\BlogContent::text($post->body));
        $this->get('/blog/caring-for-your-jewellery')->assertNotFound();

        Livewire::test(EditBlogPost::class, ['record' => $post->getRouteKey()])
            ->assertActionVisible('publish')
            ->callAction('publish', data: ['when' => 'now'])
            ->assertHasNoActionErrors()
            ->assertNotified('Post published');

        $this->assertTrue($post->fresh()->isPubliclyVisible());
        $this->get('/blog/caring-for-your-jewellery')->assertOk()->assertSee('Store pieces separately.');
    }

    public function test_reserved_slugs_are_rejected(): void
    {
        $this->actingAs($this->staff(StaffRole::BlogEditor));

        Livewire::test(CreateBlogPost::class)
            ->fillForm(['title' => 'Feed', 'slug' => 'feed', 'author_id' => auth()->id()])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_admin_access_by_role(): void
    {
        $post = $this->makePost();

        $this->actingAs($this->staff(StaffRole::BlogEditor))->get('/admin/blog/posts')->assertOk();
        $this->actingAs($this->staff(StaffRole::Auditor))->get("/admin/blog/posts/{$post->slug}/edit")->assertOk();
        $this->actingAs($this->staff(StaffRole::Auditor))->get('/admin/blog/posts/create')->assertForbidden();
        $this->actingAs($this->staff(StaffRole::MediaManager))->get('/admin/blog/posts')->assertForbidden();
    }
}
