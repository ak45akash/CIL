<?php

namespace App\Models\Crm;

use App\Enums\SubFirm;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmCallMeeting extends Model
{
    protected $table = 'crm_calls_meetings';

    protected $guarded = ['id'];

    protected $attributes = ['type' => 'call', 'status' => 'scheduled'];

    public const TYPES = ['call' => 'Call', 'meeting' => 'Meeting'];

    public const STATUSES = [
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'no_answer' => 'No answer',
        'cancelled' => 'Cancelled',
    ];

    protected function casts(): array
    {
        return ['firm' => SubFirm::class, 'scheduled_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::created(function (CrmCallMeeting $item) {
            if ($item->lead) {
                LeadActivity::record($item->lead, $item->type,
                    ucfirst($item->type).' scheduled for '.$item->scheduled_at->format('d M Y, h:i A'), $item->firm);
            }
        });
        static::updated(function (CrmCallMeeting $item) {
            if ($item->lead && $item->wasChanged('status')) {
                LeadActivity::record($item->lead, $item->type,
                    ucfirst($item->type).' marked '.(self::STATUSES[$item->status] ?? $item->status), $item->firm);
            }
        });
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', 'scheduled')->where('scheduled_at', '>=', now()->startOfDay());
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->withTrashed();
    }
}
