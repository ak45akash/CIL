<?php

namespace App\Models\Concerns;

use App\Contracts\UsesMedia;
use App\Models\Media\MediaUsage;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** @mixin \Illuminate\Database\Eloquent\Model&UsesMedia */
trait TracksMediaUsage
{
    public static function bootTracksMediaUsage(): void
    {
        static::saved(fn (UsesMedia $model) => $model->syncMediaUsages());

        // Soft-deleted records keep their references (they can be restored).
        static::deleted(function ($model) {
            if (! in_array(SoftDeletes::class, class_uses_recursive($model), true) || $model->isForceDeleting()) {
                $model->mediaUsages()->delete();
            }
        });
    }

    public function mediaUsages(): MorphMany
    {
        return $this->morphMany(MediaUsage::class, 'usable');
    }

    public function syncMediaUsages(): void
    {
        $wanted = [];

        foreach ($this->mediaReferences() as $field => $ids) {
            foreach (array_filter((array) $ids) as $id) {
                $wanted["{$field}:{$id}"] = ['field' => $field, 'media_file_id' => (int) $id];
            }
        }

        $existing = $this->mediaUsages()->get()->keyBy(fn (MediaUsage $u) => "{$u->field}:{$u->media_file_id}");

        $existing->except(array_keys($wanted))->each->delete();

        foreach (array_diff_key($wanted, $existing->all()) as $usage) {
            $this->mediaUsages()->create($usage);
        }
    }
}
