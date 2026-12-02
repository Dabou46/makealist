<?php

namespace App\Domain;

use App\Models\Draw;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tirage au sort (Secret Santa, étoiles de Noël ; legacy/app/lib/stars.php).
 * Un seul grand cercle : chacun offre au suivant, personne ne se tire soi-même, les couples ne se tirent pas
 * entre eux, et pas de paire réciproque dès qu'on est plus de deux.
 * Secret même pour l'organisateur : il ne connaît que l'état (tiré, qui a découvert sa personne).
 */
class Draws
{
    /** Les participants : les personnes fêtées (Secret Santa) ou chaque adulte des cercles invités (Noël). */
    public function participants(Event $event): Collection
    {
        if ($event->mode === Event::MODE_DRAW) {
            return $event->recipients()->orderBy('users.id')->get();
        }

        return User::whereIn('id', DB::table('circle_members')
            ->whereIn('circle_id', $event->circles()->pluck('circles.id'))->select('user_id'))
            ->where('is_managed', false)->orderBy('id')->get();
    }

    public function isDrawn(Event $event): bool
    {
        return $event->draws()->exists();
    }

    /** Le tirage peut être relancé tant que personne n'a découvert sa personne. */
    public function canRedraw(Event $event): bool
    {
        return ! $event->draws()->whereNotNull('revealed_at')->exists();
    }

    /** @return int nombre de participants tirés */
    public function draw(Event $event): int
    {
        return DB::transaction(function () use ($event) {
            if (! $this->canRedraw($event)) {
                throw new Refused('Quelqu’un a déjà découvert sa personne : le tirage ne peut plus être relancé.');
            }
            $ids = $this->participants($event)->pluck('id')->all();
            if (count($ids) < 3) {
                throw new Refused('Il faut au moins trois participants pour un tirage au sort.');
            }
            $cycle = $this->findCycle($ids, $this->couples($ids));
            if ($cycle === null) {
                throw new Refused('Impossible de trouver un tirage qui respecte les couples. Ajoute un participant ou retire un couple.');
            }
            $event->draws()->delete();
            $n = count($cycle);
            foreach ($cycle as $i => $giver) {
                Draw::create(['event_id' => $event->id, 'giver_id' => $giver, 'receiver_id' => $cycle[($i + 1) % $n]]);
            }

            return $n;
        });
    }

    /** La personne tirée par ce participant, sans la marquer découverte. */
    public function receiverFor(Event $event, User $giver): ?User
    {
        return Draw::where(['event_id' => $event->id, 'giver_id' => $giver->id])->first()?->receiver;
    }

    public function myDraw(Event $event, User $giver): ?Draw
    {
        return Draw::where(['event_id' => $event->id, 'giver_id' => $giver->id])->first();
    }

    public function reveal(Event $event, User $giver): ?User
    {
        $draw = $this->myDraw($event, $giver);
        if (! $draw) {
            return null;
        }
        $draw->revealed_at ??= now();
        $draw->save();

        return $draw->receiver;
    }

    /** Ce que l'organisateur a le droit de savoir : combien sont tirés, combien ont découvert. Jamais les paires. */
    public function status(Event $event): object
    {
        $draws = $event->draws()->get(['revealed_at']);

        return (object) ['drawn' => $draws->count(), 'revealed' => $draws->whereNotNull('revealed_at')->count()];
    }

    /** Le lecteur a-t-il tiré le propriétaire de cette liste ? */
    public function gives(int $eventId, int $giverId, int $receiverId): bool
    {
        return Draw::where(['event_id' => $eventId, 'giver_id' => $giverId, 'receiver_id' => $receiverId])->exists();
    }

    /** @return array<string, true> paires interdites « a-b » */
    private function couples(array $ids): array
    {
        $out = [];
        foreach (DB::table('couples')->whereIn('user_a_id', $ids)->whereIn('user_b_id', $ids)->get() as $c) {
            $out[$c->user_a_id.'-'.$c->user_b_id] = true;
            $out[$c->user_b_id.'-'.$c->user_a_id] = true;
        }

        return $out;
    }

    /** Mélange au hasard jusqu'à trouver un cercle sans couple côte à côte (essais bornés). */
    private function findCycle(array $ids, array $forbidden): ?array
    {
        for ($try = 0; $try < 500; $try++) {
            shuffle($ids);
            $n = count($ids);
            $ok = true;
            for ($i = 0; $i < $n; $i++) {
                if (isset($forbidden[$ids[$i].'-'.$ids[($i + 1) % $n]])) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                return $ids;
            }
        }

        return null;
    }
}
