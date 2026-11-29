<?php

namespace Tests\Feature\Blog;

use App\Actions\Media\TrashMediaFile;
use App\Enums\BlogPostStatus;
use App\Exceptions\MediaInUseException;
use App\Support\Blog\BlogContent;

class BlogContentTest extends BlogTestCase
{
    public function test_rich_content_renders_headings_lists_quotes_and_tables(): void
    {
        $html = BlogContent::html($this->doc(
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'The 4Cs']]],
            ['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [$this->paragraph('Cut')]]]],
            ['type' => 'blockquote', 'content' => [$this->paragraph('Quality first.')]],
            ['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => [
                ['type' => 'tableHeader', 'content' => [$this->paragraph('Grade')]],
                ['type' => 'tableCell', 'content' => [$this->paragraph('VS1')]],
            ]]]],
        ));

        foreach (['<h2', 'The 4Cs', '<ul', '<blockquote', '<table', '<th', 'VS1'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
    }

    public function test_dangerous_markup_is_removed(): void
    {
        $html = BlogContent::html($this->doc(
            $this->paragraph('click', [['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']]]),
            $this->paragraph('<script>alert(1)</script><img src=x onerror=alert(1)>'),
            ['type' => 'renderedCustomBlock', 'attrs' => ['id' => 'x'], 'html' => '<script>alert(2)</script>'],
        ));

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onerror=', $html);
    }

    public function test_external_links_open_safely(): void
    {
        $html = BlogContent::html($this->doc(
            $this->paragraph('GIA', [['type' => 'link', 'attrs' => ['href' => 'https://example.org/guide']]]),
            $this->paragraph('Contact', [['type' => 'link', 'attrs' => ['href' => config('app.url').'/contact']]]),
        ));

        $this->assertMatchesRegularExpression('#href="https://example.org/guide" rel="noopener noreferrer" target="_blank"#', $html);
        $this->assertDoesNotMatchRegularExpression('#/contact" rel=#', $html);
    }

    public function test_library_image_block_renders_public_images_only(): void
    {
        $public = $this->upload($this->png(1200, 800));
        $private = $this->upload($this->png(1200, 801), attributes: ['is_public' => false]);

        $html = BlogContent::html($this->doc($this->imageBlock($public->id), $this->imageBlock($private->id)));

        $this->assertStringContainsString($public->uuid, $html);
        $this->assertStringContainsString('srcset=', $html);
        $this->assertStringContainsString('<figcaption', $html);
        $this->assertStringNotContainsString($private->uuid, $html);
        $this->assertSame([$public->id, $private->id], BlogContent::mediaIds($this->doc($this->imageBlock($public->id), $this->imageBlock($private->id))));
    }

    public function test_media_used_by_posts_is_tracked_and_protected(): void
    {
        $featured = $this->upload($this->png(900, 600));
        $inline = $this->upload($this->png(900, 601));

        $post = $this->makePost(['featured_media_id' => $featured->id, 'body' => $this->doc($this->paragraph('Intro'), $this->imageBlock($inline->id))], BlogPostStatus::Published);

        $this->assertTrue($featured->isInUse());
        $this->assertTrue($inline->isInUse());
        $this->assertTrue($inline->usageReport()->first()['published']);

        $this->expectException(MediaInUseException::class);
        app(TrashMediaFile::class)->trash($this->admin, $inline);
    }

    public function test_reading_time(): void
    {
        $this->assertSame(1, BlogContent::readingMinutes($this->doc()));
        $this->assertSame(3, BlogContent::readingMinutes($this->doc($this->paragraph(str_repeat('word ', 450)))));
    }
}
