<?php

namespace App\Domain;

use App\Models\Item;
use App\Models\Reservation;

/** État d'une envie, calculé à partir de ses réservations (jamais pour son propriétaire, qui ne les charge pas). */
class ItemStatus
{
    public const FREE = 'free';
    public const TAKEN = 'taken';
    public const GROUP_OPEN = 'group_open';
    public const GROUP_CLOSED = 'group_closed';

    public static function of(Item $item): string
    {
        $reservations = $item->reservations;
        if ($reservations->isEmpty()) {
            return self::FREE;
        }
        if ($reservations->contains(fn (Reservation $r) => $r->kind === Reservation::FULL)) {
            return self::TAKEN;
        }

        return $item->group_closed ? self::GROUP_CLOSED : self::GROUP_OPEN;
    }

    /** Encore possible d'y participer : libre, ou cadeau commun ouvert. */
    public static function isAvailable(Item $item): bool
    {
        return in_array(self::of($item), [self::FREE, self::GROUP_OPEN], true);
    }
}
