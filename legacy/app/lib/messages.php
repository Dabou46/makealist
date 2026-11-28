<?php
declare(strict_types=1);

// Messagerie familiale. Un fil relie deux « côtés » :
//  - le côté auteur (asker_id), qui peut rester anonyme ;
//  - le côté destinataire (owner_id), élargi aux parents quand le destinataire est un enfant.
// Les questions sur une envie sont visibles de toute la famille sur la carte (pour éviter que cinq
// personnes demandent la même pointure) ; les messages généraux restent privés entre les deux côtés.

const ANONYMOUS_NAME = 'Un lutin anonyme';

/** Côté de $userId dans le fil : 'asker', 'owner' ou null s'il n'y participe pas. */
function thread_side(array $thread, int $userId): ?string
{
    if ($thread['asker_id'] === $userId) {
        return 'asker';
    }
    if ($thread['owner_id'] === $userId || is_guardian($userId, $thread['owner_id'])) {
        return 'owner';
    }
    return null;
}

/** Nom affiché pour l'auteur d'un message, vu par $viewerId (l'anonymat ne vaut que pour le côté destinataire). */
function message_author(array $thread, array $message, int $viewerId): string
{
    if ($message['author_id'] === $viewerId) {
        return 'Toi';
    }
    $fromAsker = $message['author_id'] === $thread['asker_id'];
    if ($fromAsker && $thread['anonymous'] && thread_side($thread, $viewerId) !== 'asker') {
        return ANONYMOUS_NAME;
    }
    return $message['author_name'];
}

function find_thread(int $id): ?array
{
    return q_auto(
        'SELECT t.*, o.name AS owner_name, a.name AS asker_name, i.title AS item_title, i.deleted_at AS item_deleted
         FROM threads t JOIN users o ON o.id = t.owner_id JOIN users a ON a.id = t.asker_id
         LEFT JOIN items i ON i.id = t.item_id WHERE t.id = ?',
        [$id]
    )->fetch() ?: null;
}

function thread_messages(int $threadId): array
{
    return q_auto(
        'SELECT m.*, u.name AS author_name FROM messages m JOIN users u ON u.id = m.author_id WHERE m.thread_id = ? ORDER BY m.id',
        [$threadId]
    )->fetchAll();
}

/** Personnes à prévenir pour un côté du fil (le destinataire, ou les parents d'un enfant). */
function side_people(array $thread, string $side): array
{
    if ($side === 'asker') {
        return [find_user($thread['asker_id'])];
    }
    $owner = find_user($thread['owner_id']);
    if (!$owner['is_child']) {
        return [$owner];
    }
    return q('SELECT u.* FROM guardians g JOIN users u ON u.id = g.guardian_id WHERE g.child_id = ?', [$owner['id']])->fetchAll();
}

/** Crée un fil avec son premier message et prévient le destinataire. */
function start_thread(array $me, array $owner, array $event, ?array $item, string $body, bool $anonymous): int
{
    db()->beginTransaction();
    q_auto(
        'INSERT INTO threads (event_id, item_id, owner_id, asker_id, anonymous, created_at, last_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$event['id'], $item['id'] ?? null, $owner['id'], $me['id'], (int) $anonymous, now(), now()]
    );
    $id = (int) db()->lastInsertId();
    q('INSERT INTO messages (thread_id, author_id, body, created_at) VALUES (?, ?, ?, ?)', [$id, $me['id'], $body, now()]);
    mark_thread_read($id, $me['id']);
    db()->commit();
    notify_thread(find_thread($id), $me, $body, true);
    return $id;
}

function reply_thread(array $thread, array $me, string $body): void
{
    q('INSERT INTO messages (thread_id, author_id, body, created_at) VALUES (?, ?, ?, ?)', [$thread['id'], $me['id'], $body, now()]);
    q('UPDATE threads SET last_at = ? WHERE id = ?', [now(), $thread['id']]);
    mark_thread_read($thread['id'], $me['id']);
    notify_thread($thread, $me, $body, false);
}

function mark_thread_read(int $threadId, int $userId): void
{
    q_auto(
        'INSERT INTO thread_reads (thread_id, user_id, read_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE read_at = VALUES(read_at)',
        [$threadId, $userId, now()]
    );
}

/** E-mail à l'autre côté du fil. Le nom de l'auteur anonyme n'y apparaît jamais. */
function notify_thread(array $thread, array $me, string $body, bool $first): void
{
    $mySide = thread_side($thread, $me['id']);
    $otherSide = $mySide === 'asker' ? 'owner' : 'asker';
    $anonymous = $mySide === 'asker' && $thread['anonymous'];
    $who = $anonymous ? ANONYMOUS_NAME : $me['name'];
    $about = $thread['item_id'] ? " sur « {$thread['item_title']} »" : '';
    $child = $otherSide === 'owner' && find_user($thread['owner_id'])['is_child'];
    $forChild = $child ? " (pour {$thread['owner_name']})" : '';
    $subject = $first
        ? ($thread['item_id'] ? "💬 Une question$about" : '💬 Tu as reçu un message') . $forChild
        : "💬 Nouvelle réponse$about";
    $link = abs_url('/messages/' . $thread['id']);
    $event = find_event($thread['event_id']);

    // Textes communs aux deux versions du mail.
    $title = $first
        ? ($thread['item_id'] ? ($child ? "Une question sur l'envie de {$thread['owner_name']}" : 'Une question sur ton envie') : ($child ? "Un message pour {$thread['owner_name']}" : 'Tu as reçu un message'))
        : 'Tu as une réponse !';
    // Espaces insécables : les guillemets et les deux-points ne se retrouvent jamais seuls en bout de ligne.
    $lead = $thread['item_id']
        ? "$who t'a écrit à propos de «\u{a0}{$thread['item_title']}\u{a0}»$forChild\u{a0}:"
        : "$who t'a écrit$forChild\u{a0}:";
    $notes = [];
    if ($anonymous) {
        $notes[] = ['#f8f0dc', '#5c4a1e', '🎭', "L'auteur a choisi de rester anonyme : tu peux lui répondre sans savoir qui c'est. Chut, c'est peut-être pour une surprise !"];
    }
    if ($thread['item_id'] && $otherSide === 'owner') {
        $notes[] = ['#e9f1eb', '#2a5441', '👀', "Ta réponse s'affichera sous l'envie, pour toute la famille : personne n'aura à reposer la question."];
    }
    $footer = "Tu peux couper ces e-mails dans « Réglages », en bas de l'accueil.";

    $h = fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $sans = "font-family:'Segoe UI',Helvetica,Arial,sans-serif";
    $serif = "font-family:Georgia,'Times New Roman',serif";
    $lights = '';
    foreach (array_merge(...array_fill(0, 6, ['#b5443b', '#b98f3e', '#2f6b52'])) as $color) {
        $lights .= "<span style=\"color:$color;font-size:13px;padding:0 9px\">&#9679;</span> ";
    }
    $notesHtml = '';
    foreach ($notes as [$bg, $ink, $emoji, $note]) {
        $notesHtml .= "<p style=\"margin:0 0 12px;background:$bg;border-radius:14px;padding:12px 16px;$sans;font-size:14px;line-height:1.55;color:$ink\">$emoji&nbsp; " . $h($note) . '</p>';
    }

    foreach (side_people($thread, $otherSide) as $user) {
        if (!$user['email'] || !$user['notify_email'] || $user['id'] === $me['id']) {
            continue;
        }
        $text = "Bonjour {$user['name']} !\n\n$lead\n\n« $body »\n\n"
            . implode("\n", array_map(fn ($n) => $n[3], $notes)) . ($notes ? "\n\n" : '')
            . "Pour lire et répondre : $link\n\n$footer";

        $html = "<div style=\"background:#fbf7f0;padding:26px 10px\">"
            . "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" align=\"center\" width=\"100%\" style=\"max-width:560px;margin:0 auto\">"
            . "<tr><td style=\"background:#2f6b52;border-radius:22px 22px 0 0;padding:30px 28px 26px;text-align:center\">"
            . '<div style="font-size:44px;line-height:1">' . ($first ? ($thread['item_id'] ? '💬' : '✉️') : '💌') . '</div>'
            . "<div style=\"$sans;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#cfe3d7;font-weight:bold;margin-top:12px\">" . $h($event['name']) . ' · ' . ($thread['item_id'] ? 'question sur une envie' : 'message') . '</div>'
            . "<div style=\"$serif;font-size:28px;line-height:1.2;color:#ffffff;font-weight:bold;margin-top:8px\">" . $h($title) . '</div>'
            . '</td></tr>'
            . "<tr><td style=\"background:#ffffff;padding:10px 0 0\"><div style=\"height:18px;line-height:18px;overflow:hidden;text-align:center\">$lights</div></td></tr>"
            . "<tr><td style=\"background:#ffffff;border-radius:0 0 22px 22px;padding:22px 30px 30px\">"
            . "<p style=\"margin:0 0 6px;$serif;font-size:20px;color:#2e2a25;font-weight:bold\">Bonjour " . $h($user['name']) . ' !</p>'
            . "<p style=\"margin:0 0 14px;$sans;font-size:16px;line-height:1.6;color:#2e2a25\">" . $h($lead) . '</p>'
            . "<div style=\"margin:0 0 22px;background:#fbf7f0;border-left:4px solid #2f6b52;border-radius:4px 16px 16px 4px;padding:14px 18px;$serif;font-size:18px;line-height:1.55;color:#2e2a25;font-style:italic\">«&nbsp;" . nl2br($h($body)) . '&nbsp;»</div>'
            . $notesHtml
            . "<p style=\"margin:22px 0 26px;text-align:center\"><a href=\"" . $h($link) . "\" style=\"display:inline-block;background:#2f6b52;color:#ffffff;text-decoration:none;$sans;font-weight:bold;font-size:18px;padding:16px 34px;border-radius:999px\">Lire et répondre&nbsp; 💬</a></p>"
            . "<p style=\"margin:0;padding-top:18px;border-top:1px solid #eee6d8;$sans;font-size:12px;line-height:1.6;color:#a59d90\">" . $h($footer) . '</p>'
            . '</td></tr>'
            . "<tr><td style=\"padding:18px 10px 0;text-align:center;$sans;font-size:12px;color:#a59d90\"><span style=\"color:#b98f3e\">&#10022;</span> Fait maison, pour la famille <span style=\"color:#b98f3e\">&#10022;</span></td></tr>"
            . '</table></div>';

        send_mail($user['email'], $subject, $text, $html);
    }
}

/** Fils de $me pour l'édition, du plus récent au plus ancien, avec le nombre de messages non lus. */
function my_threads(array $me, array $event): array
{
    return q_auto(
        'SELECT t.*, o.name AS owner_name, a.name AS asker_name, i.title AS item_title,
                (SELECT body FROM messages WHERE thread_id = t.id ORDER BY id DESC LIMIT 1) AS last_body,
                (SELECT COUNT(*) FROM messages m WHERE m.thread_id = t.id AND m.author_id <> ?
                   AND m.created_at > COALESCE((SELECT read_at FROM thread_reads r WHERE r.thread_id = t.id AND r.user_id = ?), \'1970-01-01\')) AS unread
         FROM threads t JOIN users o ON o.id = t.owner_id JOIN users a ON a.id = t.asker_id LEFT JOIN items i ON i.id = t.item_id
         WHERE t.event_id = ? AND (t.asker_id = ? OR t.owner_id = ? OR t.owner_id IN (SELECT child_id FROM guardians WHERE guardian_id = ?))
         ORDER BY t.last_at DESC',
        [$me['id'], $me['id'], $event['id'], $me['id'], $me['id'], $me['id']]
    )->fetchAll();
}

function unread_messages(array $me, ?array $event): int
{
    if (!$event) {
        return 0;
    }
    return array_sum(array_map(fn ($t) => (int) $t['unread'], my_threads($me, $event)));
}

/** Questions publiques sur les envies d'une liste : item_id => [fil + messages]. */
function item_questions(array $itemIds): array
{
    if (!$itemIds) {
        return [];
    }
    $threads = q_auto(
        'SELECT t.* FROM threads t WHERE t.item_id IN (' . marks($itemIds) . ') ORDER BY t.created_at',
        $itemIds
    )->fetchAll();
    $byItem = [];
    foreach ($threads as $t) {
        $t['messages'] = thread_messages($t['id']);
        $byItem[$t['item_id']][] = $t;
    }
    return $byItem;
}
