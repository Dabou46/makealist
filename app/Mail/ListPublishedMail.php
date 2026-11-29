<?php

namespace App\Mail;

use App\Models\GiftList;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Annonce de la première publication d'une liste. Ne dit rien des réservations. */
class ListPublishedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param list<string> $titles */
    public function __construct(public GiftList $list, public User $recipient, public array $titles) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->list->owner->name} a publié sa liste pour {$this->list->event->name}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.list-published', with: [
            'owner' => $this->list->owner,
            'event' => $this->list->event,
            'url' => route('lists.show', [$this->list->event_id, $this->list->owner_id]),
        ]);
    }
}
