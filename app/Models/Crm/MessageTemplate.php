<?php

namespace App\Models\Crm;

use App\Enums\SubFirm;
use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['channel' => 'whatsapp', 'purpose' => 'follow_up', 'is_active' => true];

    public const CHANNELS = ['whatsapp' => 'WhatsApp', 'email' => 'Email'];

    public const PURPOSES = [
        'introduction' => 'Introduction',
        'follow_up' => 'Follow-up',
        'rates' => 'Send rates',
        'meeting' => 'Meeting reminder',
        'thank_you' => 'Thank you',
        'other' => 'Other',
    ];

    protected function casts(): array
    {
        return ['firm' => SubFirm::class, 'is_active' => 'boolean'];
    }

    /**
     * Fill {{lead_name}}, {{firm}}, {{city}} and {{phone}} for a lead.
     * Without a lead, sample values show how the message will read.
     */
    public function render(?Lead $lead = null, ?SubFirm $firm = null): string
    {
        $firm ??= $this->firm ?? SubFirm::CilIndia;

        return strtr($this->body, [
            '{{lead_name}}' => $lead?->firm_name ?? 'ABC Jewellers',
            '{{firm}}' => $firm->label(),
            '{{city}}' => $lead?->city ?? 'Ludhiana',
            '{{phone}}' => $lead?->phone ?? '98765 43210',
        ]);
    }

    public function whatsappUrl(?Lead $lead = null, ?SubFirm $firm = null): ?string
    {
        if (! $lead) {
            return null;
        }

        return $lead->whatsappUrl().'?text='.rawurlencode($this->render($lead, $firm));
    }
}
