<?php

namespace App\Models\Crm;

use App\Enums\LeadPriority;
use App\Enums\SubFirm;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmTask extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'pending', 'priority' => 'medium'];

    protected function casts(): array
    {
        return [
            'firm' => SubFirm::class,
            'priority' => LeadPriority::class,
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CrmTask $task) {
            if ($task->status === 'completed') {
                $task->completed_at ??= now();
            } else {
                $task->completed_at = null;
            }
        });
        static::created(function (CrmTask $task) {
            if ($task->lead) {
                LeadActivity::record($task->lead, 'task', 'Task created: '.$task->title, $task->firm);
            }
        });
        static::updated(function (CrmTask $task) {
            if ($task->lead && $task->wasChanged('status')) {
                LeadActivity::record($task->lead, 'task', 'Task '.$task->status.': '.$task->title, $task->firm);
            }
        });
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function isOverdue(): bool
    {
        return $this->status === 'pending' && $this->due_at?->isPast();
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
