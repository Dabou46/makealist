<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    /** Membre d'un cercle invité, personne fêtée, ou organisateur. Jamais la personne fêtée d'un cadeau commun. */
    public function view(User $user, Event $event): bool
    {
        if ($event->isSurpriseFor($user)) {
            return false;
        }

        return $event->organizer_id === $user->id
            || $event->circles()->whereHas('members', fn ($q) => $q->whereKey($user->id))->exists()
            || $event->recipients()->whereKey($user->id)->exists();
    }

    public function update(User $user, Event $event): bool
    {
        return $event->organizer_id === $user->id;
    }
}
