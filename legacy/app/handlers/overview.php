<?php
declare(strict_types=1);

/**
 * Vue d'ensemble des réservations, pour un gestionnaire qui en a reçu le droit.
 * Sa propre liste en est entièrement exclue (envies et idées secrètes), pour ne pas gâcher sa surprise.
 */
function h_admin_reservations(): void
{
    $me = require_admin();
    if (!has_perm($me, 'see_reservations')) {
        fail(403, "Cette vue demande un droit particulier : dans Gestion, ouvre ta fiche de membre et coche « Voir qui a réservé quoi ».");
    }
    $event = current_event() ?? not_found();

    $items = q(
        'SELECT i.*, o.name AS owner_name, o.is_child, c.name AS creator_name
         FROM items i JOIN users o ON o.id = i.owner_id JOIN users c ON c.id = i.created_by
         WHERE i.event_id = ? AND i.owner_id <> ? AND i.deleted_at IS NULL
         ORDER BY o.name, i.priority, i.id',
        [$event['id'], $me['id']]
    )->fetchAll();
    $resRows = $items ? q(
        'SELECT r.*, u.name FROM reservations r JOIN users u ON u.id = r.user_id
         WHERE r.item_id IN (' . marks(array_column($items, 'id')) . ') ORDER BY r.created_at',
        array_column($items, 'id')
    )->fetchAll() : [];
    $resByItem = [];
    foreach ($resRows as $r) {
        $resByItem[$r['item_id']][] = $r;
    }

    // Vue « par liste »
    $lists = [];
    foreach ($items as $it) {
        $it['res'] = $resByItem[$it['id']] ?? [];
        $it['status'] = item_status($it, $it['res']);
        $lists[$it['owner_id']] ??= [
            'id' => $it['owner_id'], 'name' => $it['owner_name'], 'is_child' => $it['is_child'],
            'published' => list_published($it['owner_id'], $event['id']), 'items' => [], 'free' => 0,
        ];
        // Une liste en brouillon est promise invisible à son auteur : on n'en montre que ce qui est déjà réservé.
        if (!$lists[$it['owner_id']]['published'] && !$it['res']) {
            $lists[$it['owner_id']]['hidden'] = ($lists[$it['owner_id']]['hidden'] ?? 0) + 1;
            continue;
        }
        $lists[$it['owner_id']]['items'][] = $it;
        $lists[$it['owner_id']]['free'] += in_array($it['status'], ['free', 'group_open'], true) ? 1 : 0;
    }

    // Vue « par personne » : qui offre quoi, à qui, pour combien
    $givers = [];
    foreach ($items as $it) {
        foreach ($resByItem[$it['id']] ?? [] as $r) {
            $cost = $r['kind'] === 'part' ? $r['amount'] : $it['price'];
            $givers[$r['user_id']] ??= ['name' => $r['name'], 'rows' => [], 'total' => 0.0, 'bought' => 0];
            $givers[$r['user_id']]['rows'][] = ['item' => $it, 'res' => $r, 'cost' => $cost];
            $givers[$r['user_id']]['total'] += (float) $cost;
            $givers[$r['user_id']]['bought'] += (int) $r['purchased'];
        }
    }
    uasort($givers, fn ($a, $b) => strcmp($a['name'], $b['name']));

    render('admin_reservations', [
        'lists'    => $lists,
        'givers'   => $givers,
        'total'    => $shown = array_sum(array_map(fn ($l) => count($l['items']), $lists)),
        'reserved' => $shown - array_sum(array_map(fn ($l) => count(array_filter($l['items'], fn ($it) => !$it['res'])), $lists)),
    ]);
}

/**
 * Classement des points du jeu des lutins, pour un gestionnaire qui en a reçu le droit.
 * On affiche les succès tels qu'ils sont enregistrés : chacun les débloque en visitant le site.
 */
function h_admin_leaderboard(): void
{
    $me = require_admin();
    if (!has_perm($me, 'see_leaderboard')) {
        fail(403, "Cette vue demande un droit particulier : dans Gestion, ouvre ta fiche de membre et coche « Voir le classement des points ».");
    }
    $event = current_event() ?? not_found();
    $rows = [];
    foreach (q('SELECT * FROM users WHERE is_child = 0 ORDER BY name')->fetchAll() as $user) {
        $rows[] = ['user' => $user] + game_state($user, $event);
    }
    // Plus de points d'abord ; à égalité, plus de succès, puis ordre alphabétique.
    usort($rows, fn ($a, $b) => [$b['points'], count($b['have']), $a['user']['name']] <=> [$a['points'], count($a['have']), $b['user']['name']]);
    $rank = 0;
    $prev = null;
    foreach ($rows as $i => &$row) {
        if ($row['points'] !== $prev) {
            $rank = $i + 1;
            $prev = $row['points'];
        }
        $row['rank'] = $rank;
    }
    unset($row);
    render('admin_leaderboard', ['rows' => $rows, 'badges' => game_badges()]);
}
