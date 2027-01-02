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
        ];
    }

    protected static function booted(): void
    {
        // A new follow-up time needs a fresh reminder email.
        static::updated(function (LeadFirmState $state) {
            if ($state->wasChanged('follow_up_at')) {
                static::whereKey($state->getKey())->update(['follow_up_reminded_at' => null]);
                $state->follow_up_reminded_at = null;
            }
        });
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
