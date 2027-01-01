<?php

namespace App\Models\Certificates;

use App\Contracts\UsesMedia;
use App\Enums\CertificateStatus;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\Concerns\TracksMediaUsage;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A certificate / report record. Codes are assigned by CertificateCode and are
 * never mass-assignable; all writes go through App\Actions\Certificates\*.
 *
 * @property CertificateStatus $status
 */
class Certificate extends Model implements UsesMedia
{
    use LogsActivity, SoftDeletes, TracksMediaUsage;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => CertificateStatus::class,
            'issue_date' => 'date',
            'published_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'details' => 'array',
            'report_public' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function reportMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'report_media_id');
    }

    public function imageMedia(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'image_media_id');
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(CertificateAlias::class);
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
        $query->where('status', CertificateStatus::Published);
    }

    /** Find by current code or an old alias (for search and legacy QR links). */
    public static function findByCodeOrAlias(string $code): ?self
    {
        $code = trim($code);

        return static::whereRaw('LOWER(code) = ?', [mb_strtolower($code)])->first()
            ?? CertificateAlias::whereRaw('LOWER(alias) = ?', [mb_strtolower($code)])->first()?->certificate;
    }

    public function detail(string $key): ?string
    {
        $value = $this->details[$key] ?? null;

        return filled($value) ? (string) $value : null;
    }

    /**
     * Details visitors may see, in field order, with labels and units.
     *
     * @return list<array{key: string, label: string, value: string}>
     */
    public function publicDetails(): array
    {
        return CertificateField::activeFields()
            ->where('is_public', true)
            ->map(fn (CertificateField $f) => ($v = $this->detail($f->key)) === null ? null : [
                'key' => $f->key,
                'label' => $f->label,
                'value' => $f->unit && is_numeric($v) ? "{$v} {$f->unit}" : $v,
            ])
            ->filter()
            ->values()
            ->all();
    }

    public function isPubliclyVisible(): bool
    {
        return ! $this->trashed() && $this->status === CertificateStatus::Published;
    }

    /**
     * Terms & Conditions for the public page: this certificate's own wording,
     * else the site-wide default (if one has been approved). Null when neither
     * is set — the page then shows a neutral placeholder, never invented terms.
     */
    public function termsText(): ?string
    {
        return filled($this->terms) ? $this->terms : app(SiteSettings::class)->get('certificate_terms');
    }

    public function summary(): string
    {
        $first = CertificateField::activeFields()->first(fn ($f) => $this->detail($f->key) !== null);

        return $first ? $this->detail($first->key) : '—';
    }

    /* Media usage */

    public function mediaReferences(): array
    {
        return ['report_file' => $this->report_media_id, 'item_image' => $this->image_media_id];
    }

    public function mediaUsageLabel(): string
    {
        return "Certificate {$this->code}";
    }

    public function mediaUsageUrl(): ?string
    {
        return CertificateResource::getUrl('edit', ['record' => $this]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('certificates')
            ->logOnly(['code', 'issue_date', 'reference', 'status', 'details', 'report_media_id', 'image_media_id', 'report_public', 'terms', 'deletion_requested_at', 'deletion_requested_by'])
            ->logOnlyDirty()->dontLogEmptyChanges();
    }
}
