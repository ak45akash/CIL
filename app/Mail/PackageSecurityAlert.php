<?php

namespace App\Mail;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PackageSecurityAlert extends Mailable
{
    use Queueable, SerializesModels;

    /** @param list<array<string, mixed>> $advisories */
    public function __construct(
        public User $superAdmin,
        public array $advisories,
        public CarbonInterface $checkedAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'CIL India security alert: package update needed');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.package-security-alert');
    }
}
