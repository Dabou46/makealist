<?php

namespace App\Domain;

use App\Models\Item;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * « Je le prends », cadeau commun avec parts, « complet », libération et « acheté »
 * (legacy/app/handlers/reservations.php). Chaque opération verrouille l'envie : pas de double réservation.
 */
class Reservations
{
    public function __construct(private Visibility $visibility) {}

    public function reserve(User $user, Item $item, string $kind, ?float $amount = null, ?string $note = null): Reservation
    {
        return DB::transaction(function () use ($user, $item, $kind, $amount, $note) {
            $item = $this->lock($user, $item);
            $list = $item->giftList;
            if (! $item->is_secret && ! $list->isPublished()) {
                throw new Refused("Cette liste est masquée pour le moment : impossible d'y réserver quoi que ce soit.");
            }
            $kind = $kind === Reservation::PART ? Reservation::PART : Reservation::FULL;
            $others = $item->reservations()->where('user_id', '!=', $user->id)->pluck('kind');
            $mine = $item->reservations()->where('user_id', $user->id)->exists();

            if ($others->contains(Reservation::FULL) || ($kind === Reservation::FULL && $others->isNotEmpty())) {
                throw new Refused("Trop tard, quelqu'un vient de réserver ce cadeau.");
            }
            if ($kind === Reservation::PART && $item->group_closed && ! $mine) {
                throw new Refused('Ce cadeau commun est déjà complet.');
            }

            return Reservation::updateOrCreate(
                ['item_id' => $item->id, 'user_id' => $user->id],
                [
                    'kind' => $kind,
                    'amount' => $kind === Reservation::PART ? $amount : null,
                    'note' => $note !== null && $note !== '' ? mb_substr($note, 0, 255) : null,
                ]
            );
        });
    }

    public function release(User $user, Item $item): void
    {
        DB::transaction(function () use ($user, $item) {
            $item = $this->lock($user, $item, allowTrashed: true);
            $item->reservations()->where('user_id', $user->id)->delete();
            if (! $item->reservations()->exists() && $item->group_closed) {
                $item->forceFill(['group_closed' => false])->save();
            }
        });
    }

    /** Un participant déclare le cadeau commun complet, ou le rouvre. */
    public function toggleGroupClosed(User $user, Item $item): bool
    {
        return DB::transaction(function () use ($user, $item) {
            $item = $this->lock($user, $item);
            $isPart = $item->reservations()->where('user_id', $user->id)->where('kind', Reservation::PART)->exists();
            if (! $isPart) {
                throw new Refused('Seuls les participants peuvent faire ça.');
            }
            $item->forceFill(['group_closed' => ! $item->group_closed])->save();

            return $item->group_closed;
        });
    }

    public function togglePurchased(User $user, Reservation $reservation): void
    {
        if ($reservation->user_id !== $user->id) {
            abort(404);
        }
        $reservation->forceFill(['purchased_at' => $reservation->purchased_at ? null : now()])->save();
    }

    private function lock(User $user, Item $item, bool $allowTrashed = false): Item
    {
        $locked = Item::withTrashed()->whereKey($item->id)->lockForUpdate()->firstOrFail();
        $list = $locked->giftList;
        // Sa propre liste n'existe pas pour soi côté réservations ; une idée secrète n'existe pas pour son destinataire.
        if ($list->owner_id === $user->id || ! $this->visibility->canSeeItem($user, $locked)) {
            abort(404);
        }
        if ($list->event->archived_at) {
            throw new Refused('Cet événement est archivé.');
        }
        if ($locked->trashed() && ! $allowTrashed) {
            throw new Refused("Cette envie n'est plus disponible.");
        }

        return $locked;
    }
}
