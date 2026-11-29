<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Reservation;
use Illuminate\Http\Request;

/** « Mes achats » : ce que j'ai réservé, par événement et par personne, avec le budget (legacy/app/views/purchases.php). */
class PurchasesController extends Controller
{
    public function __invoke(Request $request)
    {
        $me = $request->user();
        $reservations = Reservation::where('user_id', $me->id)
            ->with(['item' => fn ($q) => $q->withTrashed()->with('giftList.owner:id,name', 'giftList.event')])
            ->get()
            ->filter(fn (Reservation $r) => $r->item && $r->item->giftList);

        $events = $reservations->map(fn ($r) => $r->item->giftList->event)->unique('id')
            ->sortBy(fn (Event $e) => [$e->isArchived(), $e->event_date?->timestamp ?? PHP_INT_MAX])->values();
        $current = $events->firstWhere('id', $request->integer('evenement')) ?? $events->first();

        $rows = $current ? $reservations->filter(fn ($r) => $r->item->giftList->event_id === $current->id) : collect();
        $cost = fn (Reservation $r) => (float) ($r->kind === Reservation::PART ? $r->amount : $r->item->price);
        $live = $rows->reject(fn ($r) => $r->item->trashed());

        return view('purchases', [
            'events' => $events,
            'current' => $current,
            'byOwner' => $rows->sortBy(fn ($r) => $r->item->title)->groupBy(fn ($r) => $r->item->giftList->owner->name)->sortKeys(),
            'cost' => $cost,
            'total' => $live->sum($cost),
            'bought' => $live->whereNotNull('purchased_at')->sum($cost),
        ]);
    }
}
