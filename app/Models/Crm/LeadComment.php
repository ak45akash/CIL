<?php

namespace App\Models\Crm;

use App\Enums\SubFirm;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadComment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['firm' => SubFirm::class];
    }

    protected static function booted(): void
    {
        static::created(function (LeadComment $comment) {
            LeadActivity::record($comment->lead, 'comment',
                'Comment: '.str($comment->body)->limit(120), $comment->firm);
        });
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
