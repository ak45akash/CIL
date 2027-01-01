<?php

namespace App\Mail;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StaffWelcome extends Mailable
{
    use Queueable, SerializesModels;

    public string $roleLabels;

    public function __construct(
        public User $staff,
        public string $loginUrl,
        public string $setPasswordUrl,
    ) {
        $this->roleLabels = $staff->getRoleNames()
            ->map(fn (string $role) => StaffRole::tryFrom($role)?->label() ?? $role)
            ->implode(', ');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Welcome to CIL India — your staff account is ready');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.staff-welcome-html', text: 'mail.staff-welcome');
    }
}
