<?php

namespace App\Policies;

use App\Domain\Visibility;
use App\Models\GiftList;
use App\Models\User;

/** Les autorisations des pages délèguent toutes à Visibility, pour qu'aucune règle ne soit dupliquée. */
class GiftListPolicy
{
    public function __construct(private Visibility $visibility) {}

    public function view(User $user, GiftList $list): bool
    {
        return $this->visibility->canView($user, $list);
    }

    public function update(User $user, GiftList $list): bool
    {
        return $this->visibility->canManage($user, $list);
    }

    public function addSecretIdea(User $user, GiftList $list): bool
    {
        return $this->visibility->canAddSecretIdea($user, $list);
    }

    public function seeReservers(User $user, GiftList $list): bool
    {
        return $this->visibility->canSeeReservers($user, $list);
    }
}
