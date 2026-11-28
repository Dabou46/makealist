<?php
declare(strict_types=1);

function h_home(): void
{
    $me = require_login();
    $event = current_event();
    $people = visible_people($me);

    foreach ($people as &$p) {
        $items = $event ? load_items($p['id'], $event['id'], $me) : [];
        $p['count'] = count($items);
        $p['free'] = count(array_filter($items, fn ($i) => in_array($i['status'], ['free', 'group_open'], true)));
        $p['manage'] = can_manage_list($me, $p['id']);
        $p['published'] = $event && list_published($p['id'], $event['id']);
    }
    unset($p);

    render('home', [
        'people'        => $people,
        'families'      => my_families($me['id']),
        'events'        => q('SELECT * FROM events ORDER BY event_date DESC')->fetchAll(),
        'notifications' => q('SELECT * FROM notifications WHERE user_id = ? AND read_at IS NULL ORDER BY id DESC', [$me['id']])->fetchAll(),
    ]);
}

function h_event_switch(int $id): void
{
    require_login();
    if (find_event($id)) {
        put_cookie('lc_event', (string) $id, time() + 30 * 86400);
    }
    redirect('/');
}

function h_notifs_read(): void
{
    $me = require_login();
    q('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL', [now(), $me['id']]);
    redirect('/');
}

function h_prefs(): void
{
    $me = require_login();
    q('UPDATE users SET notify_email = ? WHERE id = ?', [isset($_POST['notify_email']) ? 1 : 0, $me['id']]);
    flash('ok', 'Préférence enregistrée.');
    redirect('/');
}

function h_list(int $ownerId): void
{
    $me = require_login();
    $owner = find_user($ownerId) ?? not_found();
    if (!can_view($me, $ownerId)) {
        forbidden();
    }
    $event = current_event();
    $hasPast = $event && can_manage_list($me, $ownerId) && q(
        'SELECT 1 FROM items WHERE owner_id = ? AND event_id <> ? AND deleted_at IS NULL AND is_secret = 0 LIMIT 1',
        [$ownerId, $event['id']]
    )->fetch();

    render('list', [
        'owner'     => $owner,
        'items'     => $items = ($event ? load_items($ownerId, $event['id'], $me) : []),
        'questions' => item_questions(array_column($items, 'id')),
        'isSelf'    => $me['id'] === $ownerId,
        'canManage' => can_manage_list($me, $ownerId),
        'hasPast'   => (bool) $hasPast,
        'readOnly'  => !$event || $event['archived'],
        'published' => $event && list_published($ownerId, $event['id']),
        'announced' => $event && q_auto('SELECT 1 FROM list_announcements WHERE owner_id = ? AND event_id = ?', [$ownerId, $event['id']])->fetch(),
    ]);
}

/** Publie la liste, ou la masque à nouveau. Les réservations ne sont jamais touchées. */
function h_list_publish(int $ownerId): void
{
    $me = require_login();
    if (!find_user($ownerId) || !can_manage_list($me, $ownerId)) {
        forbidden();
    }
    $event = open_event_or_fail();
    $publish = post_str('state') === '1';
    $count = (int) q(
        'SELECT COUNT(*) FROM items WHERE owner_id = ? AND event_id = ? AND deleted_at IS NULL AND is_secret = 0',
        [$ownerId, $event['id']]
    )->fetchColumn();
    if ($publish && $count === 0) {
        flash('err', "Ajoute au moins une envie avant de publier la liste.");
    } else {
        set_list_published($ownerId, $event['id'], $publish);
        // Première publication seulement : la famille est prévenue par e-mail (sauf si on a décoché la case).
        $sent = $publish && post_str('notify') === '1' ? announce_list(find_user($ownerId), $event, $me) : 0;
        flash($publish ? 'party' : 'ok', $publish
            ? 'Liste publiée ! ' . ($sent ? "$sent proche" . ($sent > 1 ? 's ont été prévenus' : ' a été prévenu') . ' par e-mail.' : 'La famille peut maintenant la découvrir.')
            : 'Liste masquée. Les réservations déjà faites sont conservées, et tu peux la republier quand tu veux.');
    }
    redirect('/liste/' . $ownerId);
}

// ---------------------------------------------------------------- Création et modification d'une envie

function h_item_new(): void
{
    $me = require_login();
    $ownerId = (int) ($_GET['pour'] ?? $me['id']);
    $owner = find_user($ownerId) ?? not_found();
    if (!can_view($me, $ownerId)) {
        forbidden();
    }
    open_event_or_fail();
    render('item_form', [
        'item'   => ['id' => 0, 'title' => '', 'description' => '', 'price' => null, 'url' => '', 'shop' => '', 'image_url' => '', 'priority' => 2],
        'owner'  => $owner,
        'secret' => !can_manage_list($me, $ownerId),
        'errors' => [],
    ]);
}

function h_item_edit(int $id): void
{
    $me = require_login();
    $item = editable_item($me, $id);
    render('item_form', [
        'item'   => $item,
        'owner'  => find_user($item['owner_id']),
        'secret' => (bool) $item['is_secret'],
        'errors' => [],
    ]);
}

function h_item_save(): void
{
    $me = require_login();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id) {
        $old = editable_item($me, $id);
        $owner = find_user($old['owner_id']);
        $secret = (bool) $old['is_secret'];
        $event = find_event($old['event_id']);
    } else {
        $old = null;
        $owner = find_user((int) ($_POST['owner_id'] ?? 0)) ?? not_found();
        if (!can_view($me, $owner['id'])) {
            forbidden();
        }
        $secret = !can_manage_list($me, $owner['id']);
        $event = open_event_or_fail();
    }
    if ($event['archived']) {
        fail(403, 'Cette édition est archivée : les listes ne sont plus modifiables.');
    }

    $rawUrl = post_str('url', 2000);
    $rawImage = post_str('image_url', 2000);
    $rawPrice = post_str('price', 20);
    $data = [
        'title'       => post_str('title', 200),
        'description' => post_str('description', 2000),
        'price'       => parse_price($rawPrice),
        'url'         => clean_url($rawUrl),
        'shop'        => post_str('shop', 120),
        'image_url'   => clean_url($rawImage),
        // Une idée secrète n'a pas de niveau d'envie : seul le destinataire saurait le dire.
        'priority'    => $secret ? (int) ($old['priority'] ?? 2) : min(3, max(1, (int) ($_POST['priority'] ?? 2))),
    ];
    $errors = [];
    if ($data['title'] === '') {
        $errors[] = "Donne un nom à l'envie.";
    }
    if ($rawPrice !== '' && $data['price'] === null) {
        $errors[] = 'Le prix doit être un nombre (ex. 49,90).';
    }
    if ($rawUrl !== '' && $data['url'] === null) {
        $errors[] = "Le lien vers l'article n'est pas valide.";
    }
    if ($rawImage !== '' && $data['image_url'] === null) {
        $errors[] = "Le lien de l'image n'est pas valide.";
    }
    if ($errors) {
        $item = ['id' => $id, 'url' => $rawUrl, 'image_url' => $rawImage, 'price' => $rawPrice] + $data;
        render('item_form', compact('item', 'owner', 'secret', 'errors'), 422);
    }

    if ($old) {
        q(
            'UPDATE items SET title=?, description=?, price=?, url=?, shop=?, image_url=?, priority=?, updated_at=? WHERE id=?',
            [...array_values($data), now(), $id]
        );
        $changed = false;
        foreach (['title', 'description', 'url', 'shop'] as $field) {
            $changed = $changed || (string) $old[$field] !== (string) $data[$field];
        }
        $changed = $changed || (float) $old['price'] !== (float) $data['price'];
        if ($changed) {
            notify_reservers($data + $old, $me['id'], 'a été modifiée. Vérifie que ça te convient toujours.');
        }
    } else {
        q(
            'INSERT INTO items (title, description, price, url, shop, image_url, priority, event_id, owner_id, created_by, is_secret, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [...array_values($data), $event['id'], $owner['id'], $me['id'], (int) $secret, now(), now()]
        );
        $id = (int) db()->lastInsertId();
    }
    flash('ok', $old ? 'Envie modifiée.' : ($secret ? "Idée ajoutée — {$owner['name']} ne la verra pas." : 'Envie ajoutée.'));
    redirect('/liste/' . $owner['id'] . '#envie-' . $id);
}

/** Suppression douce : ceux qui avaient réservé gardent la trace dans « Mes achats ». */
function h_item_delete(int $id): void
{
    $me = require_login();
    $item = editable_item($me, $id);
    if (find_event($item['event_id'])['archived']) {
        fail(403, 'Cette édition est archivée.');
    }
    q('UPDATE items SET deleted_at = ? WHERE id = ?', [now(), $id]);
    notify_reservers($item, $me['id'], 'a été retirée de sa liste. Tu peux libérer ta réservation.');
    flash('ok', 'Envie retirée de la liste.');
    redirect('/liste/' . $item['owner_id']);
}

function editable_item(array $me, int $id): array
{
    $item = find_item($id);
    // Une idée secrète n'existe pas pour son destinataire.
    if (!$item || $item['deleted_at'] || ($item['is_secret'] && $item['owner_id'] === $me['id'])) {
        not_found();
    }
    if (!can_edit_item($me, $item)) {
        forbidden();
    }
    return $item;
}

function open_event_or_fail(): array
{
    $event = current_event();
    if (!$event) {
        fail(404, "Aucune édition n'est ouverte pour le moment.");
    }
    if ($event['archived']) {
        fail(403, 'Cette édition est archivée : les listes ne sont plus modifiables.');
    }
    return $event;
}

// ---------------------------------------------------------------- Reprise d'une édition précédente

function h_import_form(int $ownerId): void
{
    $me = require_login();
    $owner = find_user($ownerId) ?? not_found();
    if (!can_manage_list($me, $ownerId)) {
        forbidden();
    }
    $event = open_event_or_fail();
    // Volontairement sans état de réservation : reprendre « ce qui n'a pas été offert » trahirait la surprise.
    $past = q(
        'SELECT i.id, i.title, i.price, i.shop, e.name AS event_name FROM items i JOIN events e ON e.id = i.event_id
         WHERE i.owner_id = ? AND i.event_id <> ? AND i.deleted_at IS NULL AND i.is_secret = 0
         ORDER BY e.event_date DESC, i.priority, i.id',
        [$ownerId, $event['id']]
    )->fetchAll();
    render('import', compact('owner', 'past'));
}

function h_import(int $ownerId): void
{
    $me = require_login();
    if (!find_user($ownerId) || !can_manage_list($me, $ownerId)) {
        forbidden();
    }
    $event = open_event_or_fail();
    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['items'] ?? []))));
    $count = 0;
    if ($ids) {
        $count = q(
            'INSERT INTO items (event_id, owner_id, created_by, title, description, price, url, shop, image_url, priority, created_at, updated_at)
             SELECT ?, owner_id, ?, title, description, price, url, shop, image_url, priority, ?, ?
             FROM items WHERE owner_id = ? AND event_id <> ? AND deleted_at IS NULL AND is_secret = 0 AND id IN (' . marks($ids) . ')',
            [$event['id'], $me['id'], now(), now(), $ownerId, $event['id'], ...$ids]
        )->rowCount();
    }
    flash('ok', $count ? "$count envie(s) reprise(s)." : "Aucune envie sélectionnée.");
    redirect('/liste/' . $ownerId);
}

// ---------------------------------------------------------------- Aperçu d'un lien (remplissage automatique)

function h_preview(): void
{
    require_login();
    $url = clean_url($_GET['url'] ?? '');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($url ? fetch_preview($url) : [], JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT);
}
