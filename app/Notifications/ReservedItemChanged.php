<?php

namespace App\Notifications;

use App\Models\Item;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Prévient un réservant que l'envie qu'il compte offrir a été modifiée. */
class ReservedItemChanged extends Notification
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
            'message' => "L'envie « {$this->item->title} » de {$list->owner->name}, que tu as réservée, a été modifiée. Vérifie que ça te convient toujours.",
            'link' => route('lists.show', [$list->event_id, $list->owner_id]).'#envie-'.$this->item->id,
        ];
    }
}
