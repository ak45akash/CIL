<?php

namespace App\Models\Videography;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/** A product detail shown beside videos (e.g. Metal, Karat) and whether it is public by default. */
#[Fillable(['key', 'label', 'type', 'unit', 'is_public', 'is_active', 'sort'])]
class VideographyField extends Model
{
    use LogsActivity;

    public const TYPES = ['text' => 'Short text', 'number' => 'Number', 'textarea' => 'Long text'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'is_active' => 'boolean', 'sort' => 'integer'];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    /** @return Collection<int, self> */
    public static function activeFields(): Collection
    {
        return static::active()->get();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('videography')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
