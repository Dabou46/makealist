<?php

namespace App\Domain;

use App\Models\Item;
use App\Models\User;
use App\Notifications\ReservedItemRemoved;

/**
 * Retirer une envie. Le message renvoyé est le même qu'elle soit réservée ou libre : rien ne doit
 * trahir une réservation. Les réservants sont prévenus, jamais l'auteur de la liste.
 * Suppression douce : la corbeille (plus tard) pourra rétablir l'envie et ses réservations.
 */
class ItemRemoval
{
    public const MESSAGE = 'Envie retirée de la liste.';

    public function remove(User $actor, Item $item): string
    {
        $reservers = $item->reservations()->with('user')->get()
            ->pluck('user')->filter()->reject(fn (User $u) => $u->id === $actor->id);

        $item->delete();

        foreach ($reservers as $reserver) {
            $reserver->notify(new ReservedItemRemoved($item));
        }

        return self::MESSAGE;
    }
}
