<?php

namespace App\Notifications;

use App\Models\Item;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Prévient un réservant que l'envie qu'il comptait offrir a été retirée. */
class ReservedItemRemoved extends Notification
{
    use Queueable;

    public function __construct(public Item $item) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $list = $this->item->giftList;

        return [
            'message' => "L'envie « {$this->item->title} » de {$list->owner->name}, que tu as réservée, a été retirée de sa liste. Tu peux libérer ta réservation.",
            'link' => route('purchases'),
        ];
    }
}
