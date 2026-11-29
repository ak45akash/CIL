<?php

namespace App\Http\Controllers;

use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\Blog\BlogTag;
use App\Support\Blog\BlogQueries;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BlogController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(private readonly BlogQueries $blog) {}

    public function index(): View
    {
        return view('pages.blog.index', [
            'posts' => $this->blog->posts(perPage: self::PER_PAGE),
            'categories' => $this->blog->categoriesWithPosts(),
            'heading' => 'Blog',
            'intro' => null,
        ]);
    }

    public function category(BlogCategory $category): View
    {
        return view('pages.blog.index', [
            'posts' => $this->blog->posts(category: $category, perPage: self::PER_PAGE),
            'categories' => $this->blog->categoriesWithPosts(),
            'heading' => $category->name,
            'intro' => $category->description,
            'activeCategory' => $category,
        ]);
    }

    public function tag(BlogTag $tag): View
    {
        return view('pages.blog.index', [
            'posts' => $this->blog->posts(tag: $tag, perPage: self::PER_PAGE),
            'categories' => $this->blog->categoriesWithPosts(),
            'heading' => "Tagged “{$tag->name}”",
            'intro' => null,
            'noindex' => true, // thin pages: keep out of search results
        ]);
    }

    public function show(string $slug)
    {
        [$post, $moved] = $this->blog->findBySlug($slug);

        if ($moved) {
            return redirect()->to($moved->url(), 301);
        }

        abort_if($post === null, 404);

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
}
