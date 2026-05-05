<?php

namespace App\Mail;

use App\Models\TenantUserInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $invitation;

    public function __construct(TenantUserInvitation $invitation)
    {
        $this->invitation = $invitation;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You have been invited to join an organization',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invitation',
            with: ['invitation' => $this->invitation],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
