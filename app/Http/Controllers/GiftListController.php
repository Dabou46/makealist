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
        ]);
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
