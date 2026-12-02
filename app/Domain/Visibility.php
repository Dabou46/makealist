<?php

namespace App\Domain;

use App\Models\Event;
use App\Models\GiftList;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\Thread;
use App\Models\User;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Seul point d'entrée des règles de visibilité et de surprise (docs/CONTEXTE.md, § 2).
 * Toute page, API ou e-mail qui montre une liste, une envie, une réservation ou l'auteur d'un message
 * passe par ici : les données interdites ne sont même pas chargées.
 */
class Visibility
{
    public const SEE_RESERVATIONS = 'see_reservations';
    public const SEE_RANKING = 'see_ranking';

    /** @var list<Closure(User, GiftList): bool> Accès accordés par des modules (ex. le lutin et sa star). */
    private array $moduleGrants = [];

    /**
     * Un module peut ouvrir une liste à quelqu'un hors des cercles partagés.
     * Exemple (module stars, V1.1) : le lutin voit la liste de sa star, même d'un autre cercle.
     *
     * @param  Closure(User, GiftList): bool  $grant
     */
    public function grantFromModule(Closure $grant): void
    {
        $this->moduleGrants[] = $grant;
    }

    /** Le propriétaire ou l'un de ses parents (pour un profil enfant) : ceux qui gèrent la liste. */
    public function canManage(User $viewer, GiftList $list): bool
    {
        return $viewer->id === $list->owner_id || $viewer->isGuardianOf($list->owner_id);
    }

    /**
     * Voir une liste : la gérer, ou qu'elle soit publiée et que le lecteur partage avec son propriétaire
     * au moins un des cercles invités à l'événement (ou qu'un module l'y autorise).
     */
    public function canView(User $viewer, GiftList $list): bool
    {
        if ($this->isHiddenSurprise($viewer, $list)) {
            return false;
        }
        if ($this->canManage($viewer, $list)) {
            return true;
        }
        if (! $list->isPublished()) {
            return false;
        }

        return $this->isInSharedCircle($viewer, $list);
    }

    /**
     * Le public d'une liste, hors de ceux qui la gèrent :
     * - tirage au sort (Secret Santa) : seulement celui qui a tiré son propriétaire ;
     * - sinon : les membres d'un cercle partagé, plus celui qui l'a tirée comme étoile (Noël), ou un module.
     */
    private function isInSharedCircle(User $viewer, GiftList $list): bool
    {
        $event = $list->event;
        if ($event?->mode === Event::MODE_DRAW) {
            return $this->draws()->gives($list->event_id, $viewer->id, $list->owner_id);
        }

        return $this->sharedCircleIds($viewer, $list)->isNotEmpty()
            || ($event?->usesDraw() && $this->draws()->gives($list->event_id, $viewer->id, $list->owner_id))
            || $this->grantedByModule($viewer, $list);
    }

    /** Cadeau commun : la personne fêtée ne voit ni l'événement ni sa « liste », que les autres remplissent. */
    public function isHiddenSurprise(User $viewer, GiftList $list): bool
    {
        return $list->event !== null && $viewer->id === $list->owner_id && $list->event->isSurpriseFor($viewer);
    }

    private function draws(): Draws
    {
        return app(Draws::class);
    }

    /**
     * Les cercles invités à l'événement dont le lecteur et le propriétaire sont tous deux membres.
     *
     * @return Collection<int, int>
     */
    public function sharedCircleIds(User $viewer, GiftList $list): Collection
    {
        return DB::table('event_circles as ec')
            ->join('circle_members as owner_m', function ($j) use ($list) {
                $j->on('owner_m.circle_id', '=', 'ec.circle_id')->where('owner_m.user_id', $list->owner_id);
            })
            ->join('circle_members as viewer_m', function ($j) use ($viewer) {
                $j->on('viewer_m.circle_id', '=', 'ec.circle_id')->where('viewer_m.user_id', $viewer->id);
            })
            ->where('ec.event_id', $list->event_id)
            ->distinct()
            ->pluck('ec.circle_id');
    }

    /**
     * Les envies que ce lecteur peut voir, avec ou sans leurs réservations.
     * - Le propriétaire lui-même : ni idées secrètes, ni réservations (elles ne sont même pas chargées).
     * - Un parent qui gère la liste d'un enfant : tout, réservations comprises.
     * - Un membre d'un cercle partagé : tout si la liste est publiée ; sur un brouillon ou une liste
     *   masquée, seulement les idées secrètes (qu'il peut y glisser avant la publication).
     * - Personne d'autre : rien.
     * L'identité des réservants reste filtrée par reserverNameFor().
     *
     * @return Collection<int, Item>
     */
    public function visibleItems(User $viewer, GiftList $list): Collection
    {
        if ($this->isHiddenSurprise($viewer, $list)) {
            return collect();
        }
        if ($viewer->id === $list->owner_id) {
            return $this->ordered($list->items()->where('is_secret', false))->get()
                ->each(fn (Item $item) => $item->setRelation('reservations', collect()));
        }
        $query = $this->ordered($list->items()->with('reservations'));
        if ($this->canManage($viewer, $list)) {
            return $query->get();
        }
        if (! $this->isInSharedCircle($viewer, $list)) {
            return collect();
        }
        if (! $list->isPublished()) {
            $query->where('is_secret', true);
        }

        return $query->get();
    }

    /** Une envie précise, selon les mêmes règles que visibleItems() (sert aux réservations et aux formulaires). */
    public function canSeeItem(User $viewer, Item $item): bool
    {
        $list = $item->giftList;
        if ($this->isHiddenSurprise($viewer, $list)) {
            return false;
        }
        if ($viewer->id === $list->owner_id) {
            return ! $item->is_secret;
        }
        if ($this->canManage($viewer, $list)) {
            return true;
        }

        return $this->isInSharedCircle($viewer, $list) && ($list->isPublished() || $item->is_secret);
    }

    /** Les envies n°1 d'abord (les idées secrètes, sans niveau, comptent comme « ça me ferait plaisir »). */
    private function ordered($query)
    {
        return $query->orderByRaw('coalesce(priority, 2)')->orderBy('id');
    }

    /** Glisser une idée secrète : tout membre d'un cercle partagé, sauf le propriétaire, même sur un brouillon. */
    public function canAddSecretIdea(User $viewer, GiftList $list): bool
    {
        return $viewer->id !== $list->owner_id && $this->isInSharedCircle($viewer, $list);
    }

    /**
     * Nom d'un réservant tel qu'on peut le montrer : soi-même, les participants d'un cadeau commun
     * (pour s'organiser), ou un « Je le prends » seulement avec le droit « Qui offre quoi ».
     */
    public function reserverNameFor(User $viewer, Reservation $reservation, GiftList $list): ?string
    {
        if ($viewer->id === $list->owner_id) {
            return null;
        }
        // Invité sans compte (mariage, crémaillère) : son prénom, marqué comme tel.
        $name = $reservation->user_id === null ? $reservation->guest_name.' (invité)' : $reservation->user?->name;
        if (($reservation->user_id !== null && $reservation->user_id === $viewer->id) || $reservation->kind === Reservation::PART) {
            return $name;
        }

        return $this->canSeeReservers($viewer, $list) ? $name : null;
    }

    /**
     * Mariage (décision de David, 2026-12-02) : à partir du lendemain de la date, les mariés (et qui gère
     * leur liste) voient qui a offert quoi, avec le mot laissé, pour les remerciements. Jamais avant.
     */
    public function revealsGivers(GiftList $list): bool
    {
        $event = $list->event;

        return $event !== null && $event->type === 'wedding' && $event->event_date !== null
            && $event->event_date->lt(now()->startOfDay());
    }

    /**
     * « Qui nous a offert quoi » pour les mariés, après la date : les envies réservées et leurs réservants.
     * Vide pour tout autre lecteur, tout autre type, ou avant la date.
     *
     * @return Collection<int, Item>
     */
    public function giversFor(User $viewer, GiftList $list): Collection
    {
        if (! $this->canManage($viewer, $list) || ! $this->revealsGivers($list)) {
            return collect();
        }

        return $list->items()->whereHas('reservations')->with('reservations.user:id,name')->orderBy('id')->get();
    }

    /** Nom d'un réservant pour les mariés, une fois la date passée (voir giversFor). */
    public function giverName(Reservation $reservation): string
    {
        return $reservation->user_id === null ? (string) $reservation->guest_name : (string) $reservation->user?->name;
    }

    /**
     * Vue privilégiée « Qui offre quoi » : droit accordé dans un cercle, jamais sur sa propre liste
     * (ni sur celle d'un enfant qu'on gère). Sur une liste non publiée, seules les envies déjà réservées
     * apparaissent, jamais le reste du brouillon.
     *
     * @return Collection<int, Item>
     */
    public function privilegedOverview(User $viewer, GiftList $list): Collection
    {
        if (! $this->canSeeReservers($viewer, $list)) {
            return collect();
        }
        $query = $list->items()->with('reservations.user')->orderBy('id');
        if (! $list->isPublished()) {
            $query->whereHas('reservations');
        }

        return $query->get();
    }

    public function canSeeReservers(User $viewer, GiftList $list): bool
    {
        // Jamais sur sa propre liste, ni sur celle d'un enfant qu'on gère.
        if ($this->canManage($viewer, $list) || $list->event?->mode === Event::MODE_DRAW) {
            return false;
        }
        $circleIds = $this->sharedCircleIds($viewer, $list);

        return $circleIds->isNotEmpty() && DB::table('circle_member_permissions')
            ->where('user_id', $viewer->id)
            ->where('permission', self::SEE_RESERVATIONS)
            ->whereIn('circle_id', $circleIds)
            ->exists();
    }

    /**
     * Nom de l'auteur d'un fil tel qu'on peut le montrer à ce lecteur : null s'il est anonyme
     * et que le lecteur n'est pas l'auteur. Vaut pour la page, l'API et les e-mails.
     */
    public function askerNameFor(User $viewer, Thread $thread): ?string
    {
        if ($thread->anonymous && $viewer->id !== $thread->asker_id) {
            return null;
        }

        return $thread->asker?->name;
    }

    private function grantedByModule(User $viewer, GiftList $list): bool
    {
        foreach ($this->moduleGrants as $grant) {
            if ($grant($viewer, $list)) {
                return true;
            }
        }

        return false;
    }
}
