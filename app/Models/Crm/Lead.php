<?php

namespace App\Models\Crm;

use App\Enums\LeadPriority;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\SubFirm;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Lead extends Model
{
    use LogsActivity, SoftDeletes;

    protected $guarded = ['id', 'phone_normalized'];

    protected function casts(): array
    {
        return ['priority' => LeadPriority::class, 'source' => LeadSource::class];
    }

    protected static function booted(): void
    {
        static::saving(function (Lead $lead) {
            $lead->phone_normalized = self::normalizePhone((string) $lead->phone);
        });

        // Every lead starts with a fresh state for both sub-firms.
        static::created(function (Lead $lead) {
            foreach (SubFirm::cases() as $firm) {
                $lead->firmStates()->create([
                    'firm' => $firm,
                    'status' => LeadStatus::New,
                ]);
            }
            LeadActivity::record($lead, 'created', 'Lead added');
            if ($lead->assigned_to) {
                LeadActivity::record($lead, 'assigned', 'Assigned to '.($lead->assignee?->name ?? 'staff'));
            }
        });

        static::updated(function (Lead $lead) {
            if ($lead->wasChanged('assigned_to')) {
                LeadActivity::record($lead, 'assigned', $lead->assigned_to
                    ? 'Assigned to '.($lead->assignee?->name ?? 'staff')
                    : 'Assignment removed');
            }
            if ($lead->wasChanged('priority')) {
                LeadActivity::record($lead, 'priority', 'Priority set to '.$lead->priority->label());
            }
        });
    }

    /** Digits only, without the India country code or a leading zero. */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }

    public function firmStates(): HasMany
    {
        return $this->hasMany(LeadFirmState::class);
    }

    public function firmState(SubFirm|string $firm): LeadFirmState
    {
        $firm = $firm instanceof SubFirm ? $firm : SubFirm::from($firm);

        return $this->firmStates()->firstOrCreate(
            ['firm' => $firm->value],
            ['status' => LeadStatus::New],
        );
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest();
    }

    /** One-click WhatsApp chat for this lead's phone number. */
    public function whatsappUrl(): string
    {
        return 'https://wa.me/91'.$this->phone_normalized;
    }

    /** An existing lead with the same phone, written any way, if any. */
    public static function duplicateForPhone(string $phone, ?int $ignoreId = null): ?static
    {
        $normalized = self::normalizePhone($phone);
        if ($normalized === '') {
            return null;
        }

        return static::withTrashed()
            ->where('phone_normalized', $normalized)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->first();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(LeadComment::class)->latest();
    }

    public function commentsFor(SubFirm|string $firm): HasMany
    {
        $firm = $firm instanceof SubFirm ? $firm->value : $firm;

        return $this->comments()->where('firm', $firm);
    }

    public function latestComment(SubFirm|string|null $firm = null): ?LeadComment
    {
        return ($firm === null ? $this->comments() : $this->commentsFor($firm))->first();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CrmTask::class)->orderBy('due_at');
    }

    public function callsMeetings(): HasMany
    {
        return $this->hasMany(CrmCallMeeting::class)->orderBy('scheduled_at');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['firm_name', 'phone', 'email', 'city', 'state', 'assigned_to', 'priority', 'source'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
