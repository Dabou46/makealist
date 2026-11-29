<?php

namespace App\Mail;

use App\Domain\Invitations;
use App\Models\Circle;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Circle $circle, public string $name, public User $by, public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->by->name} t'invite dans « {$this->circle->name} » 🎁");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invitation', with: ['days' => Invitations::DAYS]);
    }
}
