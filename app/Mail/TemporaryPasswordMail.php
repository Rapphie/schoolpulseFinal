<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * Temporary-password recovery mail.
 *
 * It deliberately does NOT implement ShouldQueue: a queued mail would
 * serialize the plaintext password into the jobs table. Callers must
 * `send()` it.
 */
class TemporaryPasswordMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $temporaryPassword,
        public Carbon $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Temporary Password Mail',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.temporary-password');
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
