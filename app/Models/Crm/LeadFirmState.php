<?php

namespace App\Models\Crm;

use App\Enums\LeadStatus;
use App\Enums\SubFirm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One sub-firm's contact state for a lead: its own status and follow-up.
 * SMJ and CIL India never share this row, so one cannot change the other.
 */
class LeadFirmState extends Model
{
    protected $guarded = ['id', 'follow_up_reminded_at'];

    protected function casts(): array
    {
        return [
            'firm' => SubFirm::class,
            'status' => LeadStatus::class,
            'follow_up_at' => 'datetime',
            'follow_up_reminded_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (LeadFirmState $state) {
            if ($state->status === LeadStatus::Converted) {
                $state->converted_at ??= now();
            } else {
                $state->converted_at = null;
            }
        });

        static::updated(function (LeadFirmState $state) {
            // A new follow-up time needs a fresh reminder email.
            if ($state->wasChanged('follow_up_at')) {
                static::whereKey($state->getKey())->update(['follow_up_reminded_at' => null]);
                $state->follow_up_reminded_at = null;
            }
            if ($state->wasChanged('status')) {
                LeadActivity::record($state->lead, 'status',
                    'Status changed to '.$state->status->label(), $state->firm);
            }
            if ($state->wasChanged('follow_up_at') && $state->follow_up_at) {
                LeadActivity::record($state->lead, 'follow_up',
                    'Follow-up set for '.$state->follow_up_at->format('d M Y, h:i A'), $state->firm);
            }
        });
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
