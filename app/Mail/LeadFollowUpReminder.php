<?php

namespace App\Mail;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Crm\LeadFirmState;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeadFollowUpReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LeadFirmState $state) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Lead follow-up due ('.$this->state->firm->label().'): '.$this->state->lead->firm_name);
    }

    public function content(): Content
    {
        $lead = $this->state->lead;

        return new Content(text: 'mail.lead-follow-up-reminder', with: [
            'lead' => $lead,
            'subFirm' => $this->state->firm,
            'followUpAt' => $this->state->follow_up_at,
            'lastComment' => $lead->latestComment($this->state->firm),
            'url' => LeadResource::getUrl('edit', ['record' => $lead]),
        ]);
    }
}
