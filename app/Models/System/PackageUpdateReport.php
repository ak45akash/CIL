<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['checked_at', 'status', 'packages', 'notified_advisory_ids', 'error'])]
class PackageUpdateReport extends Model
{
    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'packages' => 'array',
            'notified_advisory_ids' => 'array',
        ];
    }

    public static function latestReport(): ?self
    {
        return static::query()->latest('checked_at')->latest('id')->first();
    }

    /** Advisory ids the Super Admin has already been emailed about. */
    public static function notifiedAdvisoryIds(): array
    {
        return static::query()
            ->whereNotNull('notified_advisory_ids')
            ->pluck('notified_advisory_ids')
            ->flatten()
            ->unique()
            ->values()
            ->all();
    }
}
