<?php

namespace App\Models\Site;

use App\Contracts\UsesMedia;
use App\Filament\Resources\SitePages\SitePageResource;
use App\Models\Concerns\TracksMediaUsage;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Support\Pages\PageSections;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A fixed website page. Live content is in the columns; staff edits are kept
 * in `draft` until published, so half-finished changes never reach visitors.
 */
class SitePage extends Model implements UsesMedia
{
    use LogsActivity, TracksMediaUsage;

    /** Fields staff edit (and that a draft may hold). */
    public const EDITABLE = [
        'title', 'hero_eyebrow', 'hero_title', 'hero_intro', 'hero_media_id',
        'sections', 'seo_title', 'meta_description', 'social_media_id', 'noindex',
    ];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'draft' => 'array',
            'noindex' => 'boolean',
            'draft_updated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public static function findByKey(string $key): ?self
    {
        return static::where('key', $key)->first();
    }

    public function heroMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'hero_media_id');
    }

    public function socialMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'social_media_id');
    }

    public function draftAuthor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'draft_updated_by')->withTrashed();
    }

    public function hasDraft(): bool
    {
        return $this->draft !== null;
    }

    /** Live values of the editable fields. */
    public function liveContent(): array
    {
        return collect(self::EDITABLE)->mapWithKeys(fn ($f) => [$f => $this->getAttribute($f)])->all();
    }

    /** What the editor works on: the pending draft, or else the live content. */
    public function editableContent(): array
    {
        return array_merge($this->liveContent(), $this->draft ?? []);
    }

    /** An unsaved copy showing the draft, for previews. */
    public function withDraftApplied(): self
    {
        $copy = clone $this;
        $copy->forceFill(array_intersect_key($this->draft ?? [], array_flip(self::EDITABLE)));
        $copy->unsetRelation('heroMedia')->unsetRelation('socialMedia');

        return $copy;
    }

    public function path(): string
    {
        return config("cil.pages.{$this->key}.path", '/'.$this->key);
    }

    public function url(): string
    {
        return url($this->path());
    }

    public function metaTitle(): string
    {
        return filled($this->seo_title) ? $this->seo_title : $this->title;
    }

    public function metaDescription(): string
    {
        return Str::limit(filled($this->meta_description) ? $this->meta_description : (string) ($this->hero_intro ?: config('cil.tagline')), 300, '…');
    }

    public function socialImage(): ?MediaFile
    {
        $media = $this->socialMedia ?? $this->heroMedia;

        return $media?->is_public && ! $media->trashed() && $media->isImage() ? $media : null;
    }

    /* Media usage: live and draft references both count, so nothing a draft needs can be deleted. */

    public function mediaReferences(): array
    {
        $draft = $this->draft ?? [];

        return [
            'hero_image' => array_filter([$this->hero_media_id, $draft['hero_media_id'] ?? null]),
            'social_image' => array_filter([$this->social_media_id, $draft['social_media_id'] ?? null]),
            'sections' => array_values(array_unique([
                ...PageSections::mediaIds($this->sections ?? []),
                ...PageSections::mediaIds($draft['sections'] ?? []),
            ])),
        ];
    }

    public function isPubliclyVisible(): bool
    {
        return true;
    }

    public function mediaUsageLabel(): string
    {
        return "Website page: {$this->title}";
    }

    public function mediaUsageUrl(): ?string
    {
        return SitePageResource::getUrl('edit', ['record' => $this]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('pages')
            ->logOnly(['title', 'hero_title', 'seo_title', 'meta_description', 'noindex', 'published_at'])
            ->logOnlyDirty()->dontLogEmptyChanges();
    }
}
