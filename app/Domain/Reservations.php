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

    public function reserve(User $user, Item $item, string $kind, ?float $amount = null, ?string $note = null, int $quantity = 1): Reservation
    {
        return DB::transaction(function () use ($user, $item, $kind, $amount, $note, $quantity) {
            $item = $this->lock($user, $item);
            $kind = $this->check($item, $item->reservations()->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', '!=', $user->id))->get(),
                $item->reservations()->where('user_id', $user->id)->exists(), $kind, $quantity);

            return Reservation::updateOrCreate(
                ['item_id' => $item->id, 'user_id' => $user->id],
                $this->values($item, $kind, $amount, $note, $quantity)
            );
        });
    }

    /**
     * Les règles communes à un membre et à un invité sans compte. Renvoie le type de réservation retenu.
     * - Une envie simple ne se réserve qu'une fois ; avec plusieurs exemplaires, tant qu'il en reste.
     * - Cagnotte par article (group_only) : seulement des participations.
     * - Un cadeau commun « complet » n'accepte plus de nouveau participant.
     *
     * @param  \Illuminate\Support\Collection<int, Reservation>  $others
     */
    public function check(Item $item, $others, bool $mine, string $kind, int $quantity): string
    {
        $list = $item->giftList;
        if (! $item->is_secret && ! $list->isPublished()) {
            throw new Refused("Cette liste est masquée pour le moment : impossible d'y réserver quoi que ce soit.");
        }
        $kind = $kind === Reservation::PART || $item->group_only ? Reservation::PART : Reservation::FULL;
        $multi = (int) $item->quantity > 1;
        if ($multi && $kind === Reservation::PART) {
            throw new Refused('Cette envie existe en plusieurs exemplaires : réserve plutôt le nombre que tu offres.');
        }
        $othersFull = $others->where('kind', Reservation::FULL);
        if ($multi) {
            $left = (int) $item->quantity - $othersFull->sum(fn ($r) => max(1, (int) $r->quantity));
            if ($quantity < 1 || $quantity > $left) {
                throw new Refused($left > 0 ? 'Il n’en reste que '.$left.' à offrir.' : "Trop tard, tous les exemplaires viennent d'être réservés.");
            }

            return $kind;
        }
        if ($othersFull->isNotEmpty() || ($kind === Reservation::FULL && $others->isNotEmpty())) {
            throw new Refused("Trop tard, quelqu'un vient de réserver ce cadeau.");
        }
        if ($kind === Reservation::PART && $item->group_closed && ! $mine) {
            throw new Refused('Ce cadeau commun est déjà complet.');
        }

        return $kind;
    }

    public function values(Item $item, string $kind, ?float $amount, ?string $note, int $quantity): array
    {
        return [
            'kind' => $kind,
            'quantity' => $kind === Reservation::FULL && (int) $item->quantity > 1 ? $quantity : 1,
            'amount' => $kind === Reservation::PART ? $amount : null,
            'note' => $note !== null && $note !== '' ? mb_substr($note, 0, 255) : null,
        ];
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

    /**
     * Part versée (cadeau commun) : le participant le déclare pour lui ; l'organisateur de l'événement
     * peut le cocher pour chacun, puisque c'est souvent lui qui collecte.
     */
    public function togglePaid(User $user, Reservation $reservation): bool
    {
        $item = $reservation->item()->withTrashed()->first();
        $list = $item?->giftList;
        $isOrganizer = $list && $list->event->organizer_id === $user->id && $list->owner_id !== $user->id
            && $this->visibility->canSeeItem($user, $item);
        if ($reservation->user_id !== $user->id && ! $isOrganizer) {
            abort(404);
        }
        $reservation->forceFill(['paid_at' => $reservation->paid_at ? null : now()])->save();

        return $reservation->paid_at !== null;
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
