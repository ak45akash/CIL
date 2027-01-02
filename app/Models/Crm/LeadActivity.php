<?php

namespace App\Models\Crm;

use App\Enums\SubFirm;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadActivity extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['firm' => SubFirm::class];
    }

    public static function record(Lead $lead, string $type, string $description, SubFirm|string|null $firm = null): void
    {
        static::create([
            'lead_id' => $lead->id,
            'firm' => $firm instanceof SubFirm ? $firm->value : $firm,
            'user_id' => auth()->id(),
            'type' => $type,
            'description' => $description,
        ]);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
