<?php
declare(strict_types=1);

/** Charge et verrouille une envie que $me peut réserver ; ouvre une transaction. */
function lock_reservable_item(array $me, int $id): array
{
    db()->beginTransaction();
    $item = q(
        'SELECT i.*, e.archived FROM items i JOIN events e ON e.id = i.event_id WHERE i.id = ? FOR UPDATE',
        [$id]
    )->fetch();
    if (!$item || $item['owner_id'] === $me['id']) {
        db()->rollBack();
        not_found();
    }
    if (!can_view($me, $item['owner_id'])) {
        db()->rollBack();
        forbidden();
    }
    return $item;
}

function back_to_item(array $item, string $type = '', string $message = ''): never
{
    if (db()->inTransaction()) {
        $type === 'err' ? db()->rollBack() : db()->commit();
    }
    if ($message !== '') {
        flash($type, $message);
    }
    redirect(post_str('back') === 'achats' ? '/mes-achats' : '/liste/' . $item['owner_id'] . '#envie-' . $item['id']);
}

function h_reserve(int $id): void
{
    $me = require_login();
    $item = lock_reservable_item($me, $id);
    if ($item['deleted_at'] || $item['archived']) {
        back_to_item($item, 'err', "Cette envie n'est plus disponible.");
    }
    if (!$item['is_secret'] && !list_published($item['owner_id'], $item['event_id'])) {
        back_to_item($item, 'err', "Cette liste est masquée pour le moment : impossible d'y réserver quoi que ce soit.");
    }
    $kind = post_str('kind') === 'part' ? 'part' : 'full';
    $amount = $kind === 'part' ? parse_price(post_str('amount', 20)) : null;
    $note = post_str('note', 255);

    $others = q('SELECT kind FROM reservations WHERE item_id = ? AND user_id <> ?', [$id, $me['id']])->fetchAll(PDO::FETCH_COLUMN);
    $mine = q('SELECT 1 FROM reservations WHERE item_id = ? AND user_id = ?', [$id, $me['id']])->fetch();

    if ($kind === 'full' && $others) {
        back_to_item($item, 'err', "Trop tard, quelqu'un vient de réserver ce cadeau.");
    }
    if ($kind === 'part') {
        if (in_array('full', $others, true)) {
            back_to_item($item, 'err', "Trop tard, quelqu'un vient de réserver ce cadeau.");
        }
        if ($item['group_closed'] && !$mine) {
            back_to_item($item, 'err', 'Ce cadeau commun est déjà complet.');
        }
    }
    q(
        'INSERT INTO reservations (item_id, user_id, kind, amount, note, created_at) VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE kind = VALUES(kind), amount = VALUES(amount), note = VALUES(note)',
        [$id, $me['id'], $kind, $amount, $note !== '' ? $note : null, now()]
    );
    back_to_item($item, 'party', $kind === 'full' ? game_cheer() : 'Ta participation est enregistrée, merci pour le coup de main !');
}

function h_release(int $id): void
{
    $me = require_login();
    $item = lock_reservable_item($me, $id);
    if ($item['archived']) {
        back_to_item($item, 'err', 'Cette édition est archivée.');
    }
    q('DELETE FROM reservations WHERE item_id = ? AND user_id = ?', [$id, $me['id']]);
    if (!q('SELECT 1 FROM reservations WHERE item_id = ? LIMIT 1', [$id])->fetch()) {
        q('UPDATE items SET group_closed = 0 WHERE id = ?', [$id]);
    }
    back_to_item($item, 'ok', 'Réservation libérée.');
}

/** Un participant déclare le cadeau commun complet (ou le rouvre). */
function h_group_toggle(int $id): void
{
    $me = require_login();
    $item = lock_reservable_item($me, $id);
    $part = q("SELECT 1 FROM reservations WHERE item_id = ? AND user_id = ? AND kind = 'part'", [$id, $me['id']])->fetch();
    if (!$part || $item['archived']) {
        back_to_item($item, 'err', 'Seuls les participants peuvent faire ça.');
    }
    q('UPDATE items SET group_closed = 1 - group_closed WHERE id = ?', [$id]);
    back_to_item($item);
}

function h_purchased(int $reservationId): void
{
    $me = require_login();
    q('UPDATE reservations SET purchased = 1 - purchased WHERE id = ? AND user_id = ?', [$reservationId, $me['id']]);
    redirect('/mes-achats');
}

function h_purchases(): void
{
    $me = require_login();
    $event = current_event();
    $rows = $event ? ls_q(
        'SELECT r.id AS res_id, r.kind, r.amount, r.note, r.purchased,
                i.id AS item_id, i.title, i.price, i.url, i.shop, i.deleted_at, i.group_closed, i.owner_id, u.name AS owner_name,
                (i.is_secret = 0 AND COALESCE(ls.published, 0) = 0) AS list_hidden
         FROM reservations r JOIN items i ON i.id = r.item_id JOIN users u ON u.id = i.owner_id
         LEFT JOIN list_status ls ON ls.owner_id = i.owner_id AND ls.event_id = i.event_id
         WHERE r.user_id = ? AND i.event_id = ?
         ORDER BY u.name, i.title',
        [$me['id'], $event['id']]
    )->fetchAll() : [];

    $byOwner = [];
    $total = 0.0;
    $bought = 0.0;
    foreach ($rows as $r) {
        $r['cost'] = $r['kind'] === 'part' ? $r['amount'] : $r['price'];
        if (!$r['deleted_at']) {
            $total += (float) $r['cost'];
            $bought += $r['purchased'] ? (float) $r['cost'] : 0;
        }
        $byOwner[$r['owner_name']][] = $r;
    }
    render('purchases', compact('byOwner', 'total', 'bought') + ['readOnly' => !$event || $event['archived']]);
}
