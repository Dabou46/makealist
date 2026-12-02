<?php

namespace App\Http\Controllers;

use App\Domain\Refused;
use App\Domain\Reservations;
use App\Models\Item;
use App\Models\Reservation;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(private Reservations $reservations) {}

    public function reserve(Request $request, Item $item)
    {
        $kind = $request->input('kind') === Reservation::PART ? Reservation::PART : Reservation::FULL;
        $amount = $kind === Reservation::PART && $request->filled('amount') ? parse_price($request->input('amount')) : null;
        if ($kind === Reservation::PART && $request->filled('amount') && $amount === null) {
            return $this->back($request, $item, 'err', 'La participation doit être un montant (ex. 20).');
        }
        try {
            $this->reservations->reserve($request->user(), $item, $kind, $amount, $request->string('note')->trim()->toString(),
                max(1, (int) $request->input('quantity', 1)));
        } catch (Refused $e) {
            return $this->back($request, $item, 'err', $e->getMessage());
        }

        return $this->back($request, $item, 'party', $kind === Reservation::FULL && ! $item->group_only
            ? 'Réservé ! Personne d\'autre ne pourra le prendre.'
            : 'Ta participation est enregistrée, merci pour le coup de main !');
    }

    public function release(Request $request, int $item)
    {
        $item = Item::withTrashed()->findOrFail($item);
        try {
            $this->reservations->release($request->user(), $item);
        } catch (Refused $e) {
            return $this->back($request, $item, 'err', $e->getMessage());
        }

        return $this->back($request, $item, 'ok', 'Réservation libérée.');
    }

    public function toggleGroup(Request $request, Item $item)
    {
        try {
            $closed = $this->reservations->toggleGroupClosed($request->user(), $item);
        } catch (Refused $e) {
            return $this->back($request, $item, 'err', $e->getMessage());
        }

        return $this->back($request, $item, 'ok', $closed ? 'Cadeau commun marqué complet.' : 'Le cadeau commun est rouvert aux participations.');
    }

    public function togglePaid(Request $request, Reservation $reservation)
    {
        $paid = $this->reservations->togglePaid($request->user(), $reservation);
        $item = $reservation->item()->withTrashed()->first();

        return $this->back($request, $item, 'ok', $paid ? 'Part notée comme versée.' : 'Part notée comme pas encore versée.');
    }

    public function togglePurchased(Request $request, Reservation $reservation)
    {
        $this->reservations->togglePurchased($request->user(), $reservation);

        return redirect()->route('purchases', ['evenement' => $reservation->item()->withTrashed()->first()?->giftList?->event_id]);
    }

    private function back(Request $request, Item $item, string $type, string $message)
    {
        $list = $item->giftList;
        $to = $request->input('back') === 'achats'
            ? route('purchases', ['evenement' => $list->event_id])
            : route('lists.show', [$list->event_id, $list->owner_id]).'#envie-'.$item->id;

        return redirect()->to($to)->with($type, $message);
    }
}
