<?php

namespace App\Http\Controllers;

use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\Blog\BlogPostSlugRedirect;
use App\Models\Blog\BlogTag;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BlogController extends Controller
{
    private const PER_PAGE = 12;

    public function index(): View
    {
        return view('pages.blog.index', [
            'posts' => $this->listing(BlogPost::query()),
            'categories' => $this->categoriesWithPosts(),
            'heading' => 'Blog',
            'intro' => null,
        ]);
    }

    public function category(BlogCategory $category): View
    {
        return view('pages.blog.index', [
            'posts' => $this->listing(BlogPost::query()->whereHas('categories', fn (Builder $q) => $q->whereKey($category->id))),
            'categories' => $this->categoriesWithPosts(),
            'heading' => $category->name,
            'intro' => $category->description,
            'activeCategory' => $category,
        ]);
    }

    public function tag(BlogTag $tag): View
    {
        return view('pages.blog.index', [
            'posts' => $this->listing(BlogPost::query()->whereHas('tags', fn (Builder $q) => $q->whereKey($tag->id))),
            'categories' => $this->categoriesWithPosts(),
            'heading' => "Tagged “{$tag->name}”",
            'intro' => null,
            'noindex' => true, // thin pages: keep out of search results
        ]);
    }

    public function show(string $slug)
    {
        $post = BlogPost::visible()->where('slug', $slug)->first();

        if ($post === null) {
            $redirect = BlogPostSlugRedirect::where('old_slug', $slug)->with('post')->first();

            if ($redirect?->post?->isPubliclyVisible()) {
                return redirect()->to($redirect->post->url(), 301);
            }

            abort(404);
        }

        return $this->render($post, preview: false);
    }

    /** Signed, staff-only preview of any post (drafts, scheduled, archived). */
    public function preview(Request $request, int $post)
    {
        $post = BlogPost::withTrashed()->findOrFail($post);
        abort_unless($request->user()?->can('view', $post), 403);

        return $this->render($post, preview: true);
    }

    public function feed(): Response
    {
        $posts = BlogPost::visible()->where('noindex', false)->with('author')->latest('published_at')->limit(20)->get();

        return response()
            ->view('pages.blog.feed', ['posts' => $posts], 200)
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    private function render(BlogPost $post, bool $preview)
    {
        $post->load(['author', 'categories', 'tags', 'featuredMedia.derivatives', 'socialMedia.derivatives']);

        $related = $preview ? collect() : BlogPost::visible()
            ->whereKeyNot($post->id)
            ->whereHas('categories', fn (Builder $q) => $q->whereIn('blog_categories.id', $post->categories->pluck('id')))
            ->with('featuredMedia.derivatives')
            ->latest('published_at')
            ->limit(3)
            ->get();

        $response = response()->view('pages.blog.show', compact('post', 'preview', 'related'));

        if ($preview) {
            $response->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    private function listing(Builder $query)
    {
        return $query->visible()
            ->with(['featuredMedia.derivatives', 'categories', 'author'])
            ->latest('published_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    private function categoriesWithPosts()
    {
        return BlogCategory::whereHas('posts', fn (Builder $q) => $q->visible())->orderBy('name')->get();
    }
}
