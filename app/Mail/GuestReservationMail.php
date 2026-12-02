<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** À un invité sans compte : ce qu'il a réservé et son lien personnel pour annuler. */
class GuestReservationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Event $event, public Reservation $reservation, public string $title, public string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Ta réservation pour {$this->event->name}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.guest-reservation');
    }
}
