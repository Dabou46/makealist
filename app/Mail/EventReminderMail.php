<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Rappels d'un événement daté (anniversaire, Saint-Nicolas…) :
 *   approach : aux proches, « la date approche, voici les listes » ;
 *   empty    : à la personne fêtée (ou ses parents), « ta liste est encore vide ».
 * Jamais un mot sur ce qui est réservé.
 */
class EventReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param list<array{name: string, url: string}> $lists */
    public function __construct(public Event $event, public User $recipient, public string $kind, public array $lists) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->kind === 'empty'
            ? "{$this->event->name} : une liste attend encore ses envies"
            : "{$this->event->name} approche");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.event-reminder', with: [
            'days' => (int) now()->startOfDay()->diffInDays($this->event->event_date, false),
            'eventUrl' => route('events.show', $this->event),
        ]);
    }
}
