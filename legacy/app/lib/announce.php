<?php
declare(strict_types=1);

// Annonce de liste : à la première publication, toutes les personnes qui peuvent voir la liste
// reçoivent un e-mail les invitant à aller la découvrir. Une republication après masquage ne renvoie rien.

/** Destinataires : membres qui partagent une famille avec l'auteur, ont une adresse et acceptent les e-mails. */
function announce_recipients(int $ownerId, int $actorId): array
{
    return q(
        'SELECT DISTINCT u.* FROM family_user mine
         JOIN family_user fu ON fu.family_id = mine.family_id
         JOIN users u ON u.id = fu.user_id
         WHERE mine.user_id = ? AND u.id NOT IN (?, ?) AND u.email IS NOT NULL AND u.notify_email = 1 AND u.is_child = 0
         ORDER BY u.name',
        [$ownerId, $ownerId, $actorId]
    )->fetchAll();
}

/** Envoie l'annonce si elle n'est jamais partie pour cette liste ; renvoie le nombre d'e-mails envoyés. */
function announce_list(array $owner, array $event, array $actor): int
{
    $claimed = q_auto(
        'INSERT IGNORE INTO list_announcements (owner_id, event_id, sent_by, sent_at) VALUES (?, ?, ?, ?)',
        [$owner['id'], $event['id'], $actor['id'], now()]
    )->rowCount();
    if (!$claimed) {
        return 0;
    }
    $items = q(
        'SELECT title, priority FROM items WHERE owner_id = ? AND event_id = ? AND deleted_at IS NULL AND is_secret = 0
         ORDER BY priority, id',
        [$owner['id'], $event['id']]
    )->fetchAll();

    $sent = 0;
    foreach (announce_recipients($owner['id'], $actor['id']) as $user) {
        [$subject, $text, $html] = build_announcement($owner, $event, $user, $items);
        $sent += (int) send_mail($user['email'], $subject, $text, $html);
    }
    q('UPDATE list_announcements SET recipients = ? WHERE owner_id = ? AND event_id = ?', [$sent, $owner['id'], $event['id']]);
    return $sent;
}

function build_announcement(array $owner, array $event, array $user, array $items): array
{
    $name = $owner['name'];
    $count = count($items);
    $envies = $count . ' envie' . ($count > 1 ? 's' : '');
    $link = abs_url('/liste/' . $owner['id']);
    $days = days_until($event['event_date']);
    $teaser = array_slice($items, 0, 3);
    $more = $count - count($teaser);

    $hooks = [
        'Les premiers arrivés choisissent les meilleures idées…',
        'Le premier qui réserve a gagné (un sourire le 25).',
        'Les lutins disent que certaines idées vont partir très vite.',
    ];
    $hook = $hooks[$owner['id'] % count($hooks)];
    $intro = "$name vient de publier sa liste pour {$event['name']} : $envies n'attendent plus que toi.";
    $why = "Va jeter un œil et réserve ce que tu comptes offrir : les autres verront que c'est pris, et $name n'en saura rien. $hook";
    $footer = "Tu reçois ce message parce que tu fais partie de la famille de $name. Tu peux couper ces e-mails dans « Réglages », en bas de l'accueil.";

    // ---- Version texte
    $text = "Bonjour {$user['name']} !\n\n$intro\n\n";
    foreach ($teaser as $item) {
        $text .= '• ' . $item['title'] . ($item['priority'] === 1 ? ' (son envie n°1 !)' : '') . "\n";
    }
    $text .= ($more > 0 ? "… et $more autre" . ($more > 1 ? 's' : '') . " à découvrir.\n" : '')
        . "\n$why\n\nVoir la liste de $name :\n$link\n"
        . ($days > 0 ? "\nPlus que $days jours avant le " . date_fr($event['event_date']) . ".\n" : '')
        . "\n$footer";

    // ---- Version HTML (tableaux et styles en ligne, sans image)
    $h = fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $sans = "font-family:'Segoe UI',Helvetica,Arial,sans-serif";
    $serif = "font-family:Georgia,'Times New Roman',serif";
    $lights = '';
    foreach (array_merge(...array_fill(0, 6, ['#b5443b', '#b98f3e', '#2f6b52'])) as $color) {
        $lights .= "<span style=\"color:$color;font-size:13px;padding:0 9px\">&#9679;</span> ";
    }
    $rows = '';
    foreach ($teaser as $item) {
        $star = $item['priority'] === 1
            ? " <span style=\"display:inline-block;background:#f9eae7;color:#b5443b;font-size:12px;font-weight:bold;border-radius:999px;padding:1px 9px;margin-left:4px\">envie n°1</span>"
            : '';
        $rows .= "<tr><td style=\"padding:0 0 10px\"><div style=\"background:#fbf7f0;border-radius:12px;padding:12px 16px;$sans;font-size:15px;color:#2e2a25\">"
            . '🎁&nbsp; ' . $h($item['title']) . $star . '</div></td></tr>';
    }
    if ($more > 0) {
        $rows .= "<tr><td style=\"padding:2px 4px 0;$sans;font-size:14px;color:#7d766b;font-style:italic\">… et $more autre" . ($more > 1 ? 's' : '') . ' à découvrir sur le site.</td></tr>';
    }
    $countdown = $days > 0
        ? "<p style=\"margin:0 0 22px;text-align:center;$sans;font-size:14px;color:#8c2f28\"><span style=\"display:inline-block;background:#f9eae7;border-radius:999px;padding:6px 16px\">⏳ Plus que <strong>$days jours</strong> avant le " . $h(date_fr($event['event_date'])) . '</span></p>'
        : '';

    $html = "<div style=\"background:#fbf7f0;padding:26px 10px\">"
        . "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" align=\"center\" width=\"100%\" style=\"max-width:560px;margin:0 auto\">"
        . "<tr><td style=\"background:#b5443b;border-radius:22px 22px 0 0;padding:32px 28px 26px;text-align:center\">"
        . '<div style="font-size:44px;line-height:1">📜</div>'
        . "<div style=\"$sans;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#f6d3ce;font-weight:bold;margin-top:12px\">" . $h($event['name']) . ' · nouvelle liste</div>'
        . "<div style=\"$serif;font-size:29px;line-height:1.2;color:#ffffff;font-weight:bold;margin-top:8px\">La liste de " . $h($name) . ' est en ligne !</div>'
        . '</td></tr>'
        . "<tr><td style=\"background:#ffffff;padding:10px 0 0\"><div style=\"height:18px;line-height:18px;overflow:hidden;text-align:center\">$lights</div></td></tr>"
        . "<tr><td style=\"background:#ffffff;border-radius:0 0 22px 22px;padding:22px 30px 30px\">"
        . "<p style=\"margin:0 0 6px;$serif;font-size:20px;color:#2e2a25;font-weight:bold\">Bonjour " . $h($user['name']) . ' !</p>'
        . "<p style=\"margin:0 0 22px;$sans;font-size:16px;line-height:1.6;color:#2e2a25\">" . $h($intro) . '</p>'
        . "<p style=\"margin:0 0 12px;$serif;font-size:13px;letter-spacing:1.5px;text-transform:uppercase;color:#b5443b;font-weight:bold\">Un avant-goût</p>"
        . "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" width=\"100%\" style=\"margin-bottom:20px\">$rows</table>"
        . "<p style=\"margin:0 0 24px;$sans;font-size:15px;line-height:1.6;color:#4d4841\">" . $h($why) . '</p>'
        . $countdown
        . "<p style=\"margin:0 0 26px;text-align:center\"><a href=\"" . $h($link) . "\" style=\"display:inline-block;background:#2f6b52;color:#ffffff;text-decoration:none;$sans;font-weight:bold;font-size:18px;padding:16px 34px;border-radius:999px\">Voir la liste de " . $h($name) . '&nbsp; 🎁</a></p>'
        . "<p style=\"margin:0;padding-top:18px;border-top:1px solid #eee6d8;$sans;font-size:12px;line-height:1.6;color:#a59d90\">" . $h($footer) . '</p>'
        . '</td></tr>'
        . "<tr><td style=\"padding:18px 10px 0;text-align:center;$sans;font-size:12px;color:#a59d90\"><span style=\"color:#b98f3e\">&#10022;</span> Fait maison, pour la famille <span style=\"color:#b98f3e\">&#10022;</span></td></tr>"
        . '</table></div>';

    return ["🎁 La liste de $name est en ligne !", $text, $html];
}
