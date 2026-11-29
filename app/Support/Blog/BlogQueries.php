<?php

namespace App\Support\Blog;

use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\Blog\BlogPostSlugRedirect;
use App\Models\Blog\BlogTag;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** What visitors (website and API) may see of the blog: only visible posts. */
final class BlogQueries
{
    public function posts(?BlogCategory $category = null, ?BlogTag $tag = null, int $perPage = 12): LengthAwarePaginator
    {
        return BlogPost::visible()
            ->when($category, fn (Builder $q) => $q->whereHas('categories', fn (Builder $c) => $c->whereKey($category->id)))
            ->when($tag, fn (Builder $q) => $q->whereHas('tags', fn (Builder $t) => $t->whereKey($tag->id)))
            ->with(['featuredMedia.derivatives', 'categories', 'author'])
            ->latest('published_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * A visible post by slug, or the post an old slug now points to.
     *
     * @return array{0: ?BlogPost, 1: ?BlogPost} [post, redirectTo]
     */
    public function findBySlug(string $slug): array
    {
        if ($post = BlogPost::visible()->where('slug', $slug)->first()) {
            return [$post, null];
        }

        $target = BlogPostSlugRedirect::where('old_slug', $slug)->with('post')->first()?->post;

        return [null, $target?->isPubliclyVisible() ? $target : null];
    }

    /** @return Collection<int, BlogCategory> */
    public function categoriesWithPosts(): Collection
    {
        return BlogCategory::whereHas('posts', fn (Builder $q) => $q->visible())
            ->withCount(['posts' => fn (Builder $q) => $q->visible()])
            ->orderBy('name')->get();
    }

    /** @return Collection<int, BlogTag> */
    public function tagsWithPosts(): Collection
    {
        return BlogTag::whereHas('posts', fn (Builder $q) => $q->visible())
            ->withCount(['posts' => fn (Builder $q) => $q->visible()])
            ->orderBy('name')->get();
    }
}
