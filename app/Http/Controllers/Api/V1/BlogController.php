<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BlogPostResource;
use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogTag;
use App\Support\Blog\BlogQueries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Published blog content. Drafts, scheduled and archived posts never appear. */
class BlogController extends Controller
{
    public function __construct(private readonly BlogQueries $blog) {}

    public function posts(Request $request): JsonResponse
    {
        $valid = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'category' => ['sometimes', 'string', 'max:120'],
            'tag' => ['sometimes', 'string', 'max:120'],
        ]);

        $category = isset($valid['category']) ? BlogCategory::where('slug', $valid['category'])->firstOrFail() : null;
        $tag = isset($valid['tag']) ? BlogTag::where('slug', $valid['tag'])->firstOrFail() : null;

        $posts = $this->blog->posts($category, $tag, (int) ($valid['per_page'] ?? 12));

        return $this->cached(BlogPostResource::collection($posts)->response());
    }

    public function show(string $slug): JsonResponse
    {
        [$post, $moved] = $this->blog->findBySlug($slug);
        $post ??= $moved; // old slugs return the post under its current slug
        abort_if($post === null, 404);

        $post->load(['author', 'categories', 'tags', 'featuredMedia.derivatives']);

        return $this->cached((new BlogPostResource($post))->full()->response());
    }

    public function categories(): JsonResponse
    {
        return $this->cached(response()->json(['data' => $this->blog->categoriesWithPosts()->map(fn (BlogCategory $c) => [
            'slug' => $c->slug,
            'name' => $c->name,
            'description' => $c->description,
            'post_count' => $c->posts_count,
            'web_url' => route('blog.category', $c),
        ])->values()]));
    }

    public function tags(): JsonResponse
    {
        return $this->cached(response()->json(['data' => $this->blog->tagsWithPosts()->map(fn (BlogTag $t) => [
            'slug' => $t->slug,
            'name' => $t->name,
            'post_count' => $t->posts_count,
            'web_url' => route('blog.tag', $t),
        ])->values()]));
    }

    private function cached(JsonResponse $response): JsonResponse
    {
        return $response->setPublic()->setMaxAge(60);
    }
}
