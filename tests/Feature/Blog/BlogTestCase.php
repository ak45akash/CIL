<?php

namespace Tests\Feature\Blog;

use App\Enums\BlogPostStatus;
use App\Models\Blog\BlogPost;
use Tests\Feature\Media\MediaTestCase;

abstract class BlogTestCase extends MediaTestCase
{
    /** Minimal TipTap document. */
    protected function doc(array ...$blocks): array
    {
        return ['type' => 'doc', 'content' => $blocks ?: [$this->paragraph('Diamonds are graded on cut, colour, clarity and carat.')]];
    }

    protected function paragraph(string $text, array $marks = []): array
    {
        return ['type' => 'paragraph', 'content' => [array_filter(['type' => 'text', 'text' => $text, 'marks' => $marks ?: null])]];
    }

    protected function imageBlock(int $mediaId): array
    {
        return ['type' => 'customBlock', 'attrs' => ['id' => 'library-image', 'config' => ['media_id' => $mediaId, 'caption' => 'A ring', 'width' => 'content']]];
    }

    protected function makePost(array $attributes = [], BlogPostStatus $status = BlogPostStatus::Draft, $publishedAt = null): BlogPost
    {
        $post = new BlogPost(array_merge(['title' => 'Understanding diamond clarity', 'body' => $this->doc(), 'author_id' => $this->admin->id], $attributes));
        $post->status = $status;
        $post->published_at = $publishedAt ?? ($status === BlogPostStatus::Published ? now()->subDay() : null);
        $post->save();

        return $post;
    }
}
