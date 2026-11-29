<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\Blog\BlogTag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A visible blog post. Lists get the summary; the single-post endpoint adds the body
 * (sanitised HTML, the same as the website renders). Author: display name only.
 *
 * @mixin BlogPost
 */
class BlogPostResource extends JsonResource
{
    public bool $full = false;

    public function full(): static
    {
        $this->full = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'summary' => $this->summary(40),
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'reading_minutes' => $this->reading_minutes,
            'author' => $this->author ? ['name' => $this->author->name] : null,
            'categories' => $this->categories->map(fn (BlogCategory $c) => ['slug' => $c->slug, 'name' => $c->name])->values(),
            'featured_image' => ImagePayload::public($this->featuredMedia, $this->featuredMedia?->alt_text),
            $this->mergeWhen($this->full, fn () => [
                'tags' => $this->tags->map(fn (BlogTag $t) => ['slug' => $t->slug, 'name' => $t->name])->values(),
                'body_html' => $this->html(),
                'seo' => [
                    'title' => $this->metaTitle(),
                    'description' => $this->metaDescription(),
                    'canonical_url' => $this->canonicalUrl(),
                    'noindex' => (bool) $this->noindex,
                ],
            ]),
            'api_url' => route('api.v1.blog.posts.show', $this->slug),
            'web_url' => $this->url(),
        ];
    }
}
