<?php

namespace App\Models\Blog;

use App\Contracts\UsesMedia;
use App\Enums\BlogPostState;
use App\Enums\BlogPostStatus;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Models\Concerns\TracksMediaUsage;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Support\Blog\BlogContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property BlogPostStatus $status
 */
#[Fillable([
    'title', 'slug', 'excerpt', 'body', 'author_id',
    'featured_media_id', 'social_media_id',
    'seo_title', 'meta_description', 'canonical_url', 'noindex',
])]
class BlogPost extends Model implements UsesMedia
{
    use LogsActivity, SoftDeletes, TracksMediaUsage;

    protected function casts(): array
    {
        return [
            'body' => 'array',
            'status' => BlogPostStatus::class,
            'published_at' => 'datetime',
            'noindex' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (BlogPost $post) {
            $explicit = filled($post->slug);
            $post->slug = Str::slug($explicit ? $post->slug : $post->title) ?: Str::lower(Str::random(8));

            // Auto-generated slugs get a numeric suffix if taken; explicit ones are validated by the form.
            if (! $explicit) {
                $base = $post->slug;
                for ($i = 2; static::withTrashed()->where('slug', $post->slug)->whereKeyNot($post->id)->exists(); $i++) {
                    $post->slug = "{$base}-{$i}";
                }
            }
            $post->reading_minutes = BlogContent::readingMinutes($post->body);

            // Keep links to a published post working after its slug changes.
            if ($post->exists && $post->isDirty('slug') && $post->getOriginal('published_at') !== null) {
                $old = $post->getOriginal('slug');
                BlogPostSlugRedirect::where('old_slug', $post->slug)->delete();
                BlogPostSlugRedirect::updateOrCreate(['old_slug' => $old], ['blog_post_id' => $post->id]);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /* Relations */

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id')->withTrashed();
    }

    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'featured_media_id');
    }

    public function socialMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'social_media_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(BlogCategory::class, 'blog_category_post');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(BlogTag::class, 'blog_post_tag');
    }

    public function slugRedirects(): HasMany
    {
        return $this->hasMany(BlogPostSlugRedirect::class);
    }

    /* Visibility */

    /** Published and due: the only posts visitors (and the API) may see. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', BlogPostStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeInState(Builder $query, BlogPostState $state): void
    {
        match ($state) {
            BlogPostState::Draft => $query->where('status', BlogPostStatus::Draft),
            BlogPostState::Archived => $query->where('status', BlogPostStatus::Archived),
            BlogPostState::Scheduled => $query->where('status', BlogPostStatus::Published)->where('published_at', '>', now()),
            BlogPostState::Published => $query->visible(),
        };
    }

    public function state(): BlogPostState
    {
        return match (true) {
            $this->status === BlogPostStatus::Archived => BlogPostState::Archived,
            $this->status === BlogPostStatus::Published && $this->published_at?->isFuture() => BlogPostState::Scheduled,
            $this->status === BlogPostStatus::Published => BlogPostState::Published,
            default => BlogPostState::Draft,
        };
    }

    public function isPubliclyVisible(): bool
    {
        return ! $this->trashed() && $this->state() === BlogPostState::Published;
    }

    /* Presentation */

    public function url(): string
    {
        return route('blog.show', $this->slug);
    }

    public function html(): string
    {
        return BlogContent::html($this->body);
    }

    /** Excerpt, or the first ~30 words of the body. */
    public function summary(int $words = 30): string
    {
        return filled($this->excerpt) ? $this->excerpt : Str::words(BlogContent::text($this->body), $words);
    }

    public function metaTitle(): string
    {
        return filled($this->seo_title) ? $this->seo_title : $this->title;
    }

    public function metaDescription(): string
    {
        return Str::limit(filled($this->meta_description) ? $this->meta_description : $this->summary(40), 300, '…');
    }

    public function canonicalUrl(): string
    {
        return filled($this->canonical_url) ? $this->canonical_url : $this->url();
    }

    public function socialImage(): ?MediaFile
    {
        $media = $this->socialMedia ?? $this->featuredMedia;

        return $media?->is_public && ! $media->trashed() ? $media : null;
    }

    /* Media usage */

    public function mediaReferences(): array
    {
        return [
            'featured_image' => $this->featured_media_id,
            'social_image' => $this->social_media_id,
            'body' => BlogContent::mediaIds($this->body),
        ];
    }

    public function mediaUsageLabel(): string
    {
        return "Blog post: {$this->title}";
    }

    public function mediaUsageUrl(): ?string
    {
        return BlogPostResource::getUrl('edit', ['record' => $this]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('blog')
            ->logOnly(['title', 'slug', 'status', 'published_at', 'author_id', 'featured_media_id', 'seo_title', 'meta_description', 'canonical_url', 'noindex'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
