<?php

namespace App\Http\Controllers;

use App\Domain\ItemStatus;
use App\Domain\Refused;
use App\Domain\Reservations;
use App\Domain\Visibility;
use App\Mail\GuestReservationMail;
use App\Models\Event;
use App\Models\GiftList;
use App\Models\Item;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Invités sans compte (mariage, crémaillère ; docs/TYPES-DE-LISTE.md). Avec le lien de l'événement, on voit
 * les listes publiées des personnes fêtées : envies (jamais les idées secrètes) et leur état, jamais un nom.
 * Un invité réserve avec son prénom et reçoit un lien personnel pour annuler.
 */
class GuestController extends Controller
{
    public function __construct(private Visibility $visibility, private Reservations $reservations) {}

    /** L'organisateur ou une personne fêtée active, renouvelle ou coupe le lien. */
    public function toggleLink(Request $request, Event $event)
    {
        $me = $request->user();
        abort_unless($event->hasFeature('guests'), 404);
        abort_unless($me->can('update', $event) || $event->recipients()->whereKey($me->id)->exists(), 403);
        $on = $request->input('state') !== 'off';
        $event->forceFill(['guest_token' => $on ? Str::random(40) : null])->save();

        return back()->with('ok', $on
            ? 'Nouveau lien prêt : donne-le à tes invités. Un ancien lien ne fonctionne plus.'
            : 'Lien des invités coupé : plus personne ne peut ouvrir la liste avec.');
    }

    public function show(Request $request, string $token)
    {
        $event = $this->eventFor($token);
        $me = $request->user();
        // Une personne fêtée (ou qui gère sa liste) voit l'aperçu, sans l'état des réservations : la surprise reste entière.
        $lists = $this->lists($event);
        $preview = $me && $lists->contains(fn (GiftList $l) => $this->visibility->canManage($me, $l));

        return response()->view('guests.show', [
            'event' => $event,
            'token' => $token,
            'lists' => $lists,
            'preview' => $preview,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function reserve(Request $request, string $token, Item $item)
    {
        $event = $this->eventFor($token);
        abort_unless($this->lists($event)->contains('id', $item->gift_list_id) && ! $item->is_secret, 404);
        $request->merge(['amount' => $request->filled('amount') ? (parse_price($request->input('amount')) ?? 'invalide') : null]);
        $data = $request->validate([
            'guest_name' => ['required', 'string', 'max:80'],
            'guest_email' => ['nullable', 'email', 'max:190'],
            'note' => ['nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'integer', 'between:1,99'],
            'amount' => ['nullable', 'numeric', 'min:1'],
        ], [
            'guest_name.*' => 'Indique ton prénom, pour que les mariés puissent te remercier… sans savoir ce que tu offres.',
            'guest_email.*' => "L'adresse e-mail n'est pas valide.",
            'amount.*' => 'La participation doit être un montant (ex. 30).',
        ]);
        $key = Str::random(40);
        try {
            $reservation = DB::transaction(function () use ($item, $data, $key) {
                $item = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();
                $kind = $this->reservations->check($item, $item->reservations()->get(), false,
                    $item->group_only ? Reservation::PART : Reservation::FULL, (int) ($data['quantity'] ?? 1));

                return Reservation::create($this->reservations->values($item, $kind, $data['amount'] ?? null, $data['note'] ?? null, (int) ($data['quantity'] ?? 1)) + [
                    'item_id' => $item->id,
                    'user_id' => null,
                    'guest_name' => trim($data['guest_name']),
                    'guest_email' => $data['guest_email'] ?? null,
                    'guest_token_hash' => hash('sha256', $key),
                ]);
            });
        } catch (Refused $e) {
            return redirect()->to(route('guests.show', $token).'#envie-'.$item->id)->with('err', $e->getMessage());
        }
        $link = route('guests.mine', [$token, $key]);
        if ($reservation->guest_email) {
            Mail::to($reservation->guest_email)->queue(new GuestReservationMail($event, $reservation, $item->title, $link));
        }

        return redirect()->to($link)->with('party', 'Merci ! C’est réservé, personne d’autre ne pourra le prendre.');
    }

    public function mine(string $token, string $key)
    {
        $event = $this->eventFor($token);
        $reservation = $this->reservationFor($event, $key);

        return response()->view('guests.mine', [
            'event' => $event,
            'token' => $token,
            'key' => $key,
            'reservation' => $reservation,
            'item' => $reservation->item,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function cancel(string $token, string $key)
    {
        $event = $this->eventFor($token);
        $reservation = $this->reservationFor($event, $key);
        $item = $reservation->item;
        $reservation->delete();
        if ($item && ! $item->reservations()->exists() && $item->group_closed) {
            $item->forceFill(['group_closed' => false])->save();
        }

        return redirect()->route('guests.show', $token)->with('ok', 'Réservation annulée : l’envie est de nouveau libre.');
    }

    private function eventFor(string $token): Event
    {
        $event = Event::where('guest_token', $token)->first();
        abort_unless($event && $event->hasFeature('guests') && ! $event->isArchived(), 404);

        return $event;
    }

    private function reservationFor(Event $event, string $key): Reservation
    {
        $reservation = Reservation::where('guest_token_hash', hash('sha256', $key))->whereNull('user_id')->with('item.giftList')->first();
        abort_unless($reservation && $reservation->item && $reservation->item->giftList->event_id === $event->id, 404);

        return $reservation;
    }

    /** Les listes publiées des personnes fêtées, avec leurs envies (jamais les idées secrètes). */
    private function lists(Event $event)
    {
        return GiftList::where('event_id', $event->id)->where('status', GiftList::PUBLISHED)
            ->whereIn('owner_id', $event->recipients()->pluck('users.id'))
            ->with(['owner', 'items' => fn ($q) => $q->where('is_secret', false)->with('reservations')->orderByRaw('coalesce(priority, 2)')->orderBy('id')])
            ->get();
    }
}
