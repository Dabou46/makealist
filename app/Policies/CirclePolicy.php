<?php

namespace App\Policies;

use App\Models\Circle;
use App\Models\User;

class CirclePolicy
{
    public function view(User $user, Circle $circle): bool
    {
        return $circle->hasMember($user);
    }

    /** Inviter, nommer un organisateur, accorder un droit, retirer un membre. */
    public function manage(User $user, Circle $circle): bool
    {
        return $circle->isOrganizer($user);
    }
}
