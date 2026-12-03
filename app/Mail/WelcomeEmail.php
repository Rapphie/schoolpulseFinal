<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Welcome mail carrying initial credentials.
 *
 * It deliberately does NOT implement ShouldQueue: a queued mail would
 * serialize the plaintext password into the jobs table. Callers must
 * `send()` it.
 */
class WelcomeEmail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $password,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to SchoolPulse - Your Account Details',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.welcome-email');
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
