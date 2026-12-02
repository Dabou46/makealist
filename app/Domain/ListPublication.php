<?php

namespace App\Domain;

use App\Mail\ListPublishedMail;
use App\Models\Event;
use App\Models\GiftList;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Publication d'une liste (legacy/app/lib/publish.php et announce.php). Une liste naît en brouillon ; on la publie
 * quand elle est prête, on peut la masquer à nouveau sans toucher aux réservations. À la toute première
 * publication seulement, les proches qui peuvent la voir sont prévenus par e-mail.
 */
class ListPublication
{
    public function __construct(private Visibility $visibility) {}

    /** @return int le nombre de proches prévenus */
    public function publish(GiftList $list, User $actor, bool $announce = true): int
    {
        if (! $list->items()->where('is_secret', false)->exists()) {
            throw new Refused('Ajoute au moins une envie avant de publier la liste.');
        }
        $list->publish();
        if (! $announce) {
            return 0;
        }
        $claimed = GiftList::whereKey($list->id)->whereNull('announced_at')->update(['announced_at' => now()]);
        if (! $claimed) {
            return 0;
        }
        $recipients = $this->announceRecipients($list, $actor);
        $titles = $list->items()->where('is_secret', false)->orderBy('priority')->orderBy('id')->pluck('title');
        foreach ($recipients as $user) {
            Mail::to($user->email)->queue(new ListPublishedMail($list, $user, $titles->all()));
        }

        return $recipients->count();
    }

    public function hide(GiftList $list): void
    {
        $list->forceFill(['status' => GiftList::HIDDEN])->save();
    }

    /**
     * Les adultes qui partagent avec l'auteur un cercle invité à l'événement, ont une adresse et acceptent
     * les e-mails. Ni l'auteur, ni la personne qui publie (un parent pour un enfant).
     *
     * @return Collection<int, User>
     */
    public function announceRecipients(GiftList $list, User $actor): Collection
    {
        // Tirage au sort : seule la personne qui a tiré l'auteur peut voir sa liste.
        if ($list->event->mode === Event::MODE_DRAW) {
            return User::whereIn('id', DB::table('draws')->where('event_id', $list->event_id)
                ->where('receiver_id', $list->owner_id)->select('giver_id'))
                ->whereKeyNot($actor->id)->whereNotNull('email')->where('notify_email', true)->get();
        }
        $circleIds = DB::table('event_circles as ec')
            ->join('circle_members as m', 'm.circle_id', '=', 'ec.circle_id')
            ->where('ec.event_id', $list->event_id)
            ->where('m.user_id', $list->owner_id)
            ->pluck('ec.circle_id');

        return User::query()
            ->whereIn('id', DB::table('circle_members')->whereIn('circle_id', $circleIds)->select('user_id'))
            ->whereNotIn('id', [$list->owner_id, $actor->id])
            ->whereNotNull('email')
            ->where('is_managed', false)
            ->where('notify_email', true)
            ->orderBy('name')
            ->get();
    }
}
