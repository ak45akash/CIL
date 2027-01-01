<?php

namespace App\Models\Videography;

use App\Contracts\UsesMedia;
use App\Enums\VideographyStatus;
use App\Filament\Resources\VideographyItems\VideographyItemResource;
use App\Models\Certificates\Certificate;
use App\Models\Concerns\TracksMediaUsage;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A product video with its product details. Separate from certificates:
 * a Certification ID here is just a detail, never a required link.
 *
 * @property VideographyStatus $status
 */
class VideographyItem extends Model implements UsesMedia
{
    use LogsActivity, SoftDeletes, TracksMediaUsage;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => VideographyStatus::class,
            'code_date' => 'date',
            'published_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'details' => 'array',
            'hidden_fields' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'video_code';
    }

    public function videoMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'video_media_id');
    }

    public function posterMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'poster_media_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function deletionRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deletion_requested_by')->withTrashed();
    }

    public function deletionRequested(): bool
    {
        return $this->deletion_requested_at !== null;
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', VideographyStatus::Published);
    }

    public function detail(string $key): ?string
    {
        $value = $this->details[$key] ?? null;

        return filled($value) ? (string) $value : null;
    }

    /** Is this field shown publicly on this video (field default, minus per-video hiding)? */
    public function showsField(VideographyField $field): bool
    {
        return $field->is_public && ! in_array($field->key, $this->hidden_fields ?? [], true);
    }

    /** @return list<array{key: string, label: string, value: string}> */
    public function publicDetails(): array
    {
        return VideographyField::activeFields()
            ->filter(fn (VideographyField $f) => $this->showsField($f))
            ->map(fn (VideographyField $f) => ($v = $this->detail($f->key)) === null ? null : [
                'key' => $f->key,
                'label' => $f->label,
                'value' => $f->unit && is_numeric($v) ? "{$v} {$f->unit}" : $v,
            ])
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Product Details rows exactly as the old cilindia.in video result
     * showed them: Video ID first, then every active public field in
     * order (empty values as a dash). Certification ID links to its
     * report search when a report exists, else shows a dash; the lab
     * reads CIL INDIA for CIL-certified articles, as on the old site.
     *
     * @return list<array{label: string, value: string, highlight?: bool, url?: string}>
     */
    public function productDetailsRows(): array
    {
        $rows = [['label' => 'Video ID', 'value' => $this->video_code, 'highlight' => true]];
        $certificationId = $this->detail('certification_id');

        foreach (VideographyField::activeFields() as $field) {
            if (! $this->showsField($field)) {
                continue;
            }

            $value = $this->detail($field->key);
            $row = ['label' => $field->label, 'value' => '–'];

            if ($field->key === 'certification_id') {
                if ($value !== null) {
                    $row['value'] = $value;
                    $row['url'] = '/?s='.urlencode($value);
                }
            } elseif ($field->key === 'certification_lab') {
                $row['value'] = $value === '1' || ($value === null && $certificationId !== null)
                    ? 'CIL INDIA'
                    : ($value ?? '–');
            } elseif ($value !== null) {
                $row['value'] = $field->unit && is_numeric($value) ? "{$value} {$field->unit}" : $value;
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /** Per-video terms, else the site-wide default disclaimer (if one has been approved). */
    public function disclaimer(): ?string
    {
        return filled($this->terms) ? $this->terms : app(SiteSettings::class)->get('videography_disclaimer');
    }

    /** A certificate with the same code as the Certification ID detail, if one exists. Informational only. */
    public function matchingCertificate(): ?Certificate
    {
        $id = $this->detail('certification_id');

        return $id ? Certificate::findByCodeOrAlias($id) : null;
    }

    public function isPubliclyVisible(): bool
    {
        return ! $this->trashed() && $this->status === VideographyStatus::Published;
    }

    public function displayTitle(): string
    {
        return $this->title ?: ($this->detail('article') ?? $this->video_code);
    }

    /* Media usage */

    public function mediaReferences(): array
    {
        return ['video' => $this->video_media_id, 'poster' => $this->poster_media_id];
    }

    public function mediaUsageLabel(): string
    {
        return "Video {$this->video_code}";
    }

    public function mediaUsageUrl(): ?string
    {
        return VideographyItemResource::getUrl('edit', ['record' => $this]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('videography')
            ->logOnly(['video_code', 'video_id', 'title', 'status', 'details', 'hidden_fields', 'video_media_id', 'poster_media_id', 'terms', 'deletion_requested_at', 'deletion_requested_by'])
            ->logOnlyDirty()->dontLogEmptyChanges();
    }
}
