<?php

namespace App\Domain;

use App\Models\Event;
use App\Models\GiftList;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Les personnes dont un lecteur peut voir la liste pour un événement (l'accueil de la version familiale),
 * avec l'état de leur liste tel que ce lecteur a le droit de le connaître.
 */
class EventPeople
{
    public function __construct(private Visibility $visibility, private Draws $draws) {}

    /**
     * @return Collection<int, object{user: User, list: ?GiftList, manage: bool, published: bool, count: int, free: int}>
     */
    public function for(User $viewer, Event $event): Collection
    {
        $eventCircleIds = $event->circles()->pluck('circles.id');
        $sharedCircleIds = DB::table('circle_members')->where('user_id', $viewer->id)
            ->whereIn('circle_id', $eventCircleIds)->pluck('circle_id');
        $childIds = $viewer->children()->pluck('users.id');

        $ids = DB::table('circle_members')->whereIn('circle_id', $sharedCircleIds)->pluck('user_id')
            ->merge(DB::table('circle_members')->whereIn('circle_id', $eventCircleIds)->whereIn('user_id', $childIds)->pluck('user_id'))
            ->push($viewer->id)
            ->unique();
        if ($event->mode !== Event::MODE_EVERYONE) {
            $ids = $ids->intersect($event->recipients()->pluck('users.id'));
        }
        if ($event->mode === Event::MODE_DRAW) {
            // Tirage au sort : sa propre liste, celles qu'on gère, et celle de la personne découverte.
            $draw = $this->draws->myDraw($event, $viewer);
            $ids = $ids->filter(fn ($id) => $id === $viewer->id || $childIds->contains($id))
                ->merge($draw?->revealed_at ? [$draw->receiver_id] : [])->unique();
        }
        if ($event->mode === Event::MODE_SURPRISE) {
            $ids = $ids->reject(fn ($id) => $id === $viewer->id);
        }

        $lists = GiftList::where('event_id', $event->id)->whereIn('owner_id', $ids)->get()->keyBy('owner_id');

        return User::whereIn('id', $ids)->orderBy('name')->get()->map(function (User $user) use ($viewer, $lists, $event) {
            $list = $lists->get($user->id) ?? new GiftList(['event_id' => $event->id, 'owner_id' => $user->id]);
            $items = $this->visibility->visibleItems($viewer, $list);
            $mine = $user->id === $viewer->id;

            return (object) [
                'user' => $user,
                'list' => $list->exists ? $list : null,
                'manage' => $this->visibility->canManage($viewer, $list),
                'published' => $list->isPublished(),
                'count' => $items->count(),
                'free' => $mine ? 0 : $items->filter(fn ($i) => ItemStatus::isAvailable($i))->count(),
            ];
        });
    }
}
