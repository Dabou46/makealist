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
    /** Plusieurs exemplaires : une partie est réservée, il en reste. */
    public const PARTLY = 'partly';

    public static function of(Item $item): string
    {
        $reservations = $item->reservations;
        if ($reservations->isEmpty()) {
            return self::FREE;
        }
        if ($reservations->contains(fn (Reservation $r) => $r->kind === Reservation::FULL)) {
            return self::remaining($item) > 0 ? self::PARTLY : self::TAKEN;
        }

        return $item->group_closed ? self::GROUP_CLOSED : self::GROUP_OPEN;
    }

    /** Exemplaires encore libres (une envie simple : 1 ou 0). */
    public static function remaining(Item $item): int
    {
        $taken = $item->reservations->where('kind', Reservation::FULL)->sum(fn (Reservation $r) => max(1, (int) $r->quantity));

        return max(0, max(1, (int) $item->quantity) - $taken);
    }

    /** Encore possible d'y participer : libre, en partie réservée, ou cadeau commun ouvert. */
    public static function isAvailable(Item $item): bool
    {
        return in_array(self::of($item), [self::FREE, self::PARTLY, self::GROUP_OPEN], true);
    }
}
