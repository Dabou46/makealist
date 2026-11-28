<?php
declare(strict_types=1);

// Droits particuliers, accordés membre par membre depuis la gestion.
// see_reservations : vue d'ensemble de qui a réservé quoi, sur toutes les listes sauf la sienne.
// see_leaderboard  : classement des points du jeu des lutins (les succès trahissent un peu l'activité de chacun).

const PERMISSIONS = [
    'see_reservations' => 'Voir qui a réservé quoi sur toutes les listes (sauf la sienne)',
    'see_leaderboard'  => 'Voir le classement des points du jeu des lutins',
];

function user_permissions(int $userId, bool $fresh = false): array
{
    static $cache = [];
    if ($fresh || !isset($cache[$userId])) {
        $cache[$userId] = q_auto('SELECT permission FROM user_permissions WHERE user_id = ?', [$userId])->fetchAll(PDO::FETCH_COLUMN);
    }
    return $cache[$userId];
}

/** Un droit particulier ne vaut que pour un gestionnaire. */
function has_perm(array $user, string $permission): bool
{
    return (bool) $user['is_admin'] && in_array($permission, user_permissions($user['id']), true);
}
