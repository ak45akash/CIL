<?php

namespace Tests\Feature\Blog;

use App\Enums\BlogPostState;
use App\Enums\BlogPostStatus;
use App\Models\Blog\BlogPost;
use App\Support\Blog\BlogContent;
use Database\Seeders\BlogPosts2027Seeder;
use Database\Seeders\BlogScheduled2027Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BlogScheduled2027SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->staff(\App\Enums\StaffRole::SuperAdmin);
        // Freeze "today" as Friday 1 January 2027 so the schedule is exact.
        Carbon::setTestNow(Carbon::create(2027, 1, 1, 12, 0, 0, 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_seeder_schedules_fifty_posts_every_wednesday_at_two_pm(): void
    {
        $this->seed(BlogPosts2027Seeder::class);
        $this->seed(BlogScheduled2027Seeder::class);
        $this->seed(BlogScheduled2027Seeder::class);

        // The earlier five published and five draft posts are untouched.
        $this->assertSame(60, BlogPost::count(), '50 scheduled plus the earlier 10, no duplicates on re-run');
        $this->assertSame(5, BlogPost::query()->inState(BlogPostState::Draft)->count());
        $scheduled = BlogPost::query()->inState(BlogPostState::Scheduled)
            ->orderBy('published_at')->get();
        $this->assertCount(50, $scheduled);

        foreach ($scheduled as $index => $post) {
            $expected = Carbon::create(2027, 1, 6, 14, 0, 0, 'Asia/Kolkata')->addWeeks($index);
            $this->assertTrue($post->published_at->equalTo($expected), $post->slug.' schedule date');
            $this->assertTrue($post->published_at->isWednesday(), $post->slug.' is a Wednesday');
            $this->assertSame('14:00', $post->published_at->format('H:i'), $post->slug.' at 2 PM');
            $this->assertSame(BlogPostStatus::Published, $post->status);

            $this->assertNotEmpty($post->seo_title, $post->slug);
            $this->assertNotEmpty($post->meta_description, $post->slug);
            $this->assertNotEmpty($post->excerpt, $post->slug);
            $this->assertNotNull($post->featured_media_id, $post->slug.' hero image');
            $this->assertNotSame([], BlogContent::mediaIds($post->body), $post->slug.' inline image');
            $this->assertGreaterThanOrEqual(3, $post->reading_minutes, $post->slug.' has real length');
            $body = json_encode($post->body);
            $this->assertStringContainsString('/reports-and-certifications', $body, $post->slug.' internal link');
            $this->assertStringContainsString('98787 88318', $body, $post->slug.' phone');
        }

        $this->assertSame('2027-01-06', $scheduled->first()->published_at->format('Y-m-d'));
        $this->assertSame('2027-12-15', $scheduled->last()->published_at->format('Y-m-d'));

        // Scheduled posts are not public yet: not on the index, not openable.
        $this->get('/blog')->assertOk()->assertDontSee($scheduled->first()->title);
        $this->get('/blog/'.$scheduled->first()->slug)->assertNotFound();

        // When the first Wednesday 2 PM arrives, it goes live on its own.
        Carbon::setTestNow(Carbon::create(2027, 1, 6, 14, 0, 0, 'Asia/Kolkata'));
        $this->get('/blog/'.$scheduled->first()->slug)->assertOk()->assertSee('<img', false);
        $this->get('/blog/'.$scheduled->get(1)->slug)->assertNotFound();
    }
}
