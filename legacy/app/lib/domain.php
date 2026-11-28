<?php
declare(strict_types=1);

const PRIORITIES = [1 => "J'adorerais", 2 => 'Ça me ferait plaisir', 3 => 'Pourquoi pas'];

// ---------------------------------------------------------------- Personnes et droits

function find_user(int $id): ?array
{
    return q('SELECT * FROM users WHERE id = ?', [$id])->fetch() ?: null;
}

function is_guardian(int $guardianId, int $childId): bool
{
    return (bool) q('SELECT 1 FROM guardians WHERE guardian_id = ? AND child_id = ?', [$guardianId, $childId])->fetch();
}

function shares_family(int $a, int $b): bool
{
    return (bool) q(
        'SELECT 1 FROM family_user x JOIN family_user y ON y.family_id = x.family_id
         WHERE x.user_id = ? AND y.user_id = ? LIMIT 1',
        [$a, $b]
    )->fetch();
}

/** Peut consulter la liste de $ownerId. */
function can_view(array $me, int $ownerId): bool
{
    // La star tirée au sort peut être d'une autre famille : son « lutin » doit quand même voir sa liste.
    return $me['id'] === $ownerId || is_guardian($me['id'], $ownerId) || shares_family($me['id'], $ownerId)
        || is_my_star($me['id'], $ownerId);
}

/** Peut gérer la liste de $ownerId comme la sienne (soi-même, ou parent d'un enfant). */
function can_manage_list(array $me, int $ownerId): bool
{
    return $me['id'] === $ownerId || is_guardian($me['id'], $ownerId);
}

function can_edit_item(array $me, array $item): bool
{
    if ($item['created_by'] === $me['id']) {
        return true;
    }
    return !$item['is_secret'] && can_manage_list($me, $item['owner_id']);
}

/**
 * Personnes visibles par $me : membres de ses familles et enfants dont il a la charge.
 * Chaque ligne porte 'families' => [id => nom] limité aux familles de $me.
 */
function visible_people(array $me): array
{
    $rows = q(
        'SELECT u.id, u.name, u.is_child, f.id AS family_id, f.name AS family_name
         FROM family_user mine
         JOIN family_user fu ON fu.family_id = mine.family_id
         JOIN families f ON f.id = fu.family_id
         JOIN users u ON u.id = fu.user_id
         WHERE mine.user_id = ?
         ORDER BY u.name, f.name',
        [$me['id']]
    )->fetchAll();

    $people = [];
    foreach ($rows as $r) {
        $people[$r['id']] ??= ['id' => $r['id'], 'name' => $r['name'], 'is_child' => $r['is_child'], 'families' => []];
        $people[$r['id']]['families'][$r['family_id']] = $r['family_name'];
    }
    $children = q(
        'SELECT u.id, u.name, u.is_child FROM guardians g JOIN users u ON u.id = g.child_id WHERE g.guardian_id = ?',
        [$me['id']]
    )->fetchAll();
    foreach ($children as $c) {
        $people[$c['id']] ??= $c + ['families' => []];
    }
    $people[$me['id']] ??= ['id' => $me['id'], 'name' => $me['name'], 'is_child' => 0, 'families' => []];
    return $people;
}

function my_families(int $userId): array
{
    return q(
        'SELECT f.id, f.name FROM families f JOIN family_user fu ON fu.family_id = f.id WHERE fu.user_id = ? ORDER BY f.name',
        [$userId]
    )->fetchAll(PDO::FETCH_KEY_PAIR);
}

// ---------------------------------------------------------------- Éditions

function current_event(): ?array
{
    static $event = false;
    if ($event !== false) {
        return $event;
    }
    $id = (int) ($_COOKIE['lc_event'] ?? 0);
    if ($id && ($event = q('SELECT * FROM events WHERE id = ?', [$id])->fetch())) {
        return $event;
    }
    $event = q(
        'SELECT * FROM events ORDER BY archived ASC, (event_date >= ?) DESC, ABS(DATEDIFF(event_date, ?)) ASC LIMIT 1',
        [date('Y-m-d'), date('Y-m-d')]
    )->fetch() ?: null;
    return $event;
}

function find_event(int $id): ?array
{
    return q('SELECT * FROM events WHERE id = ?', [$id])->fetch() ?: null;
}

// ---------------------------------------------------------------- Envies et réservations

function find_item(int $id): ?array
{
    return q('SELECT * FROM items WHERE id = ?', [$id])->fetch() ?: null;
}

/**
 * Envies d'une personne telles que $me a le droit de les voir.
 * Règle de la surprise : pour sa propre liste, ni idées secrètes ni réservations ne sont chargées.
 */
function load_items(int $ownerId, int $eventId, array $me): array
{
    $self = $me['id'] === $ownerId;
    // Liste en brouillon : les autres n'en voient que les idées secrètes, qui ne viennent pas de son auteur.
    $draft = !list_published($ownerId, $eventId) && !can_manage_list($me, $ownerId);
    $items = q(
        'SELECT i.*, c.name AS creator_name FROM items i JOIN users c ON c.id = i.created_by
         WHERE i.owner_id = ? AND i.event_id = ? AND i.deleted_at IS NULL' . ($self ? ' AND i.is_secret = 0' : '') . ($draft ? ' AND i.is_secret = 1' : '') . '
         ORDER BY i.priority, i.id',
        [$ownerId, $eventId]
    )->fetchAll();

    $byItem = [];
    if (!$self && $items) {
        $ids = array_column($items, 'id');
        $rows = q(
            'SELECT r.*, u.name FROM reservations r JOIN users u ON u.id = r.user_id
             WHERE r.item_id IN (' . marks($ids) . ') ORDER BY r.created_at',
            $ids
        )->fetchAll();
        foreach ($rows as $r) {
            $byItem[$r['item_id']][] = $r;
        }
    }
    foreach ($items as &$item) {
        $item['res'] = $byItem[$item['id']] ?? [];
        $item['status'] = $self ? null : item_status($item, $item['res']);
    }
    return $items;
}

/** free | taken | group_open | group_closed */
function item_status(array $item, array $reservations): string
{
    if (!$reservations) {
        return 'free';
    }
    foreach ($reservations as $r) {
        if ($r['kind'] === 'full') {
            return 'taken';
        }
    }
    return $item['group_closed'] ? 'group_closed' : 'group_open';
}

// ---------------------------------------------------------------- Notifications et rappels

function notify(int $userId, string $message, string $link): void
{
    q(
        'INSERT INTO notifications (user_id, message, link, created_at) VALUES (?, ?, ?, ?)',
        [$userId, $message, $link, now()]
    );
    $user = find_user($userId);
    if ($user && $user['email'] && $user['notify_email']) {
        send_mail($user['email'], 'Une envie que tu as réservée a changé', "Bonjour {$user['name']},\n\n$message\n\n" . abs_url($link));
    }
}

/** Prévient ceux qui ont réservé une envie, sauf l'auteur de la modification. */
function notify_reservers(array $item, int $actorId, string $what): void
{
    $owner = find_user($item['owner_id']);
    $ids = q('SELECT user_id FROM reservations WHERE item_id = ? AND user_id <> ?', [$item['id'], $actorId])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $userId) {
        notify((int) $userId, "L'envie « {$item['title']} » de {$owner['name']}, que tu as réservée, $what", '/mes-achats');
    }
}

/**
 * Destinataires d'un rappel « liste vide » : [user => ligne users, names => listes vides à sa charge].
 */
function empty_list_targets(array $event): array
{
    // Une liste compte quand elle est publiée et contient au moins une envie.
    $filled = ls_q(
        'SELECT DISTINCT i.owner_id FROM items i
         JOIN list_status ls ON ls.owner_id = i.owner_id AND ls.event_id = i.event_id AND ls.published = 1
         WHERE i.event_id = ? AND i.deleted_at IS NULL AND i.is_secret = 0',
        [$event['id']]
    )->fetchAll(PDO::FETCH_COLUMN);
    $filled = array_flip($filled);

    $targets = [];
    foreach (q('SELECT * FROM users WHERE email IS NOT NULL AND notify_email = 1')->fetchAll() as $user) {
        $names = isset($filled[$user['id']]) ? [] : ['la tienne'];
        $children = q(
            'SELECT u.id, u.name FROM guardians g JOIN users u ON u.id = g.child_id WHERE g.guardian_id = ?',
            [$user['id']]
        )->fetchAll();
        foreach ($children as $child) {
            if (!isset($filled[$child['id']])) {
                $names[] = 'celle de ' . $child['name'];
            }
        }
        if ($names) {
            $targets[] = ['user' => $user, 'names' => $names];
        }
    }
    return $targets;
}

/** Envoie les rappels « liste vide ». Avec $logKind, chaque personne ne le reçoit qu'une fois. */
function send_empty_list_reminders(array $event, ?string $logKind = null): int
{
    $sent = 0;
    $days = days_until($event['event_date']);
    foreach (empty_list_targets($event) as $t) {
        $user = $t['user'];
        if ($logKind && !reminder_claim($user['id'], $event['id'], $logKind)) {
            continue;
        }
        $body = "Bonjour {$user['name']},\n\n"
            . "Il manque encore une liste d'envies publiée pour {$event['name']} : " . implode(', ', $t['names']) . ".\n"
            . ($days > 0 ? "Il reste $days jours, et la famille attend des idées !\n" : '')
            . "\nPour la remplir : " . abs_url('/liste/' . $user['id'])
            . "\n(La connexion se fait avec ton adresse e-mail, sans mot de passe.)";
        $sent += (int) send_mail($user['email'], "{$event['name']} : ta liste d'envies", $body);
    }
    return $sent;
}

/** Note qu'un rappel est envoyé ; false s'il l'avait déjà été. */
function reminder_claim(int $userId, int $eventId, string $kind): bool
{
    return q(
        'INSERT IGNORE INTO reminder_log (user_id, event_id, kind, sent_at) VALUES (?, ?, ?, ?)',
        [$userId, $eventId, $kind, now()]
    )->rowCount() > 0;
}
