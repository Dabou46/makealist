<?php

namespace App\Http\Controllers;

use App\Domain\ListPublication;
use App\Domain\Refused;
use App\Domain\Visibility;
use App\Models\Event;
use App\Models\GiftList;
use App\Models\User;
use Illuminate\Http\Request;

/** La liste d'une personne pour un événement (legacy/app/views/list.php). */
class GiftListController extends Controller
{
    public function __construct(private Visibility $visibility) {}

    public function show(Request $request, Event $event, User $owner)
    {
        $this->authorize('view', $event);
        $me = $request->user();
        abort_unless($event->acceptsListFrom($owner), 404);
        $list = GiftList::firstOrNew(['event_id' => $event->id, 'owner_id' => $owner->id]);
        $manage = $this->visibility->canManage($me, $list);
        // Ni lecteur autorisé, ni personne pouvant y glisser une idée : cette liste n'existe pas pour lui.
        abort_unless($this->visibility->canView($me, $list) || $this->visibility->canAddSecretIdea($me, $list), 404);
        // Elle existe dès qu'on la regarde : un brouillon vide est invisible, et c'est là qu'on glisse les idées secrètes.
        if (! $list->exists) {
            $list->save();
            $list->refresh();
        }

        $items = $this->visibility->visibleItems($me, $list);
        $items->load('creator:id,name', 'reservations.user:id,name');
        $permanent = $event->type === 'permanent' ? null : $this->permanentListOf($owner);

        return view('lists.show', [
            'event' => $event,
            'owner' => $owner,
            'list' => $list,
            'items' => $items,
            'isSelf' => $owner->is($me),
            'canManage' => $manage,
            'readOnly' => $event->isArchived(),
            'published' => $list->isPublished(),
            'visibility' => $this->visibility,
            'givers' => $this->visibility->giversFor($me, $list),
            // Liste permanente du même propriétaire : on y pioche (si on gère) ou on la consulte (si on la voit).
            'permanent' => $permanent && ($manage ? $permanent->items()->where('is_secret', false)->exists() : $this->visibility->canView($me, $permanent)) ? $permanent : null,
        ]);
    }

    /** Piocher dans sa liste permanente : choisir les envies à recopier dans la liste de cet événement. */
    public function pick(Request $request, GiftList $list)
    {
        [$source] = $this->pickSource($request, $list);

        return view('lists.pick', [
            'list' => $list,
            'source' => $source,
            'items' => $source->items()->where('is_secret', false)->orderByRaw('coalesce(priority, 2)')->orderBy('id')->get(),
            'already' => $list->items()->where('is_secret', false)->pluck('title')->map(fn ($t) => mb_strtolower($t))->all(),
        ]);
    }

    /** Copie des envies (jamais des réservations ni des idées secrètes : la surprise reste entière). */
    public function copyPicked(Request $request, GiftList $list)
    {
        [$source] = $this->pickSource($request, $list);
        $ids = array_map('intval', (array) $request->input('items', []));
        $items = $source->items()->where('is_secret', false)->whereIn('id', $ids)->get();
        foreach ($items as $item) {
            $list->items()->create($item->only(['title', 'description', 'price', 'url', 'shop', 'image_url', 'priority', 'quantity', 'group_only'])
                + ['created_by' => $request->user()->id, 'is_secret' => false]);
        }

        return redirect()->route('lists.show', [$list->event_id, $list->owner_id])
            ->with('ok', $items->isEmpty() ? 'Aucune envie choisie.' : plural($items->count(), 'envie recopiée', 'envies recopiées').' depuis la liste permanente.');
    }

    private function pickSource(Request $request, GiftList $list): array
    {
        abort_unless($this->visibility->canManage($request->user(), $list), 404);
        abort_if($list->event->isArchived() || $list->event->type === 'permanent', 404);
        $source = $this->permanentListOf($list->owner);
        abort_unless($source !== null, 404);

        return [$source];
    }

    /** La liste permanente (la plus récente) d'une personne, s'il y en a une. */
    private function permanentListOf(User $owner): ?GiftList
    {
        return GiftList::where('owner_id', $owner->id)
            ->whereHas('event', fn ($q) => $q->where('type', 'permanent')->whereNull('archived_at'))
            ->latest('id')->first();
    }

    /** Ma liste pour un événement : raccourci depuis l'accueil. */
    public function mine(Request $request, Event $event)
    {
        return redirect()->route('lists.show', [$event, $request->user()]);
    }

    public function publish(Request $request, GiftList $list, ListPublication $publication)
    {
        abort_unless($this->visibility->canManage($request->user(), $list), 403);
        abort_if($list->event->isArchived(), 403, 'Cet événement est archivé.');
        $back = redirect()->route('lists.show', [$list->event_id, $list->owner_id]);

        if (! $request->boolean('state')) {
            $publication->hide($list);

            return $back->with('ok', 'Liste masquée. Les réservations déjà faites sont conservées, et tu peux la republier quand tu veux.');
        }
        try {
            $sent = $publication->publish($list, $request->user(), $request->boolean('notify'));
        } catch (Refused $e) {
            return $back->with('err', $e->getMessage());
        }

        return $back->with('party', 'Liste publiée ! '.($sent
            ? plural($sent, 'proche').($sent > 1 ? ' ont été prévenus' : ' a été prévenu').' par e-mail.'
            : 'Tes proches peuvent maintenant la découvrir.'));
    }
}
