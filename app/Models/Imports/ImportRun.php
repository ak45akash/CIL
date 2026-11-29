<?php

namespace App\Models\Imports;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One CSV import: the stored file, the mode, and the outcome of every row. */
class ImportRun extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['row_results' => 'array', 'finished_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function hasErrors(): bool
    {
        return collect($this->row_results ?? [])->contains(fn ($r) => $r['outcome'] === 'error');
    }
}
