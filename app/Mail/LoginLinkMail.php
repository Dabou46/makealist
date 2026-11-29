<?php

namespace App\Mail;

use App\Domain\MagicLink;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LoginLinkMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Ton lien de connexion');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.login-link', with: ['minutes' => MagicLink::MINUTES]);
    }
}
