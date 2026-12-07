<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * New login details for any kind of account (admin, staff, owner, manager,
 * tenant, technician...) after someone with access reset them.
 */
class AccountCredentialsReset extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public string $roleLabel,
        public string $email,
        public string $password,
        public string $loginUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your Terra login details have been reset');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.account-credentials-reset');
    }
}
