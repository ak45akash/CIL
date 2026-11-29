<?php

namespace App\Models\Site;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enquiry extends Model
{
    use SoftDeletes;

    public const TOPICS = [
        'certification' => 'Certification / grading',
        'report' => 'Question about a report',
        'videography' => 'Jewellery videography',
        'partnership' => 'Working with CIL (jewellers)',
        'other' => 'Something else',
    ];

    protected $guarded = ['id', 'status', 'handled_by', 'handled_at', 'ip_hash', 'user_agent'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by')->withTrashed();
    }

    public function topicLabel(): string
    {
        return self::TOPICS[$this->topic] ?? $this->topic;
    }
}
