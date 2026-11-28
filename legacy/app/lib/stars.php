<?php
declare(strict_types=1);

// Tirage des stars : l'admin choisit les participants, chacun reçoit au hasard une « star »
// (quelqu'un d'autre du tirage) pour qui il prévoit un plus beau cadeau. Les attributions sont secrètes :
// même l'admin ne les voit pas, il ne voit que qui a déjà découvert sa star.

const STAR_MIN = 3;

function star_draw(?array $event): ?array
{
    if (!$event) {
        return null;
    }
    return q_auto('SELECT * FROM star_draws WHERE event_id = ?', [$event['id']])->fetch() ?: null;
}

/** La star de $userId pour l'édition : ligne users + revealed_at, ou null. */
function my_star(int $userId, ?array $event): ?array
{
    static $cache = [];
    if (!$event) {
        return null;
    }
    $key = $userId . '-' . $event['id'];
    if (!array_key_exists($key, $cache)) {
        $cache[$key] = q_auto(
            'SELECT u.*, a.revealed_at FROM star_draws d
             JOIN star_assignments a ON a.draw_id = d.id AND a.giver_id = ?
             JOIN users u ON u.id = a.star_id
             WHERE d.event_id = ?',
            [$userId, $event['id']]
        )->fetch() ?: null;
    }
    return $cache[$key];
}

/** $ownerId est-il la star de $userId pour l'édition en cours ? */
function is_my_star(int $userId, int $ownerId): bool
{
    $star = my_star($userId, current_event());
    return $star !== null && $star['id'] === $ownerId;
}

/** Membres pouvant participer : adultes avec une adresse e-mail. */
function star_eligible(): array
{
    return q('SELECT * FROM users WHERE is_child = 0 AND email IS NOT NULL ORDER BY name')->fetchAll();
}

/**
 * Attribution au hasard en un seul grand cercle : A → B → C → … → A.
 * Personne ne se tire soi-même, et à partir de 3 participants, jamais deux personnes l'une pour l'autre.
 */
function star_shuffle(array $ids): array
{
    shuffle($ids);
    $pairs = [];
    foreach ($ids as $i => $giver) {
        $pairs[$giver] = $ids[($i + 1) % count($ids)];
    }
    return $pairs;
}

/** Lance le tirage et envoie les e-mails. Renvoie [nombre de participants, nombre d'e-mails partis]. */
function run_star_draw(array $event, array $admin, array $ids): array
{
    db()->beginTransaction();
    q_auto('INSERT INTO star_draws (event_id, created_by, created_at) VALUES (?, ?, ?)', [$event['id'], $admin['id'], now()]);
    $drawId = (int) db()->lastInsertId();
    foreach (star_shuffle($ids) as $giver => $star) {
        q('INSERT INTO star_assignments (draw_id, giver_id, star_id) VALUES (?, ?, ?)', [$drawId, $giver, $star]);
    }
    db()->commit();

    $sent = 0;
    foreach ($ids as $id) {
        $sent += (int) send_star_mail(find_user($id), $event, $admin);
    }
    return [count($ids), $sent];
}

/** E-mail « ta star t'attend » : il ne contient pas le nom, seulement le lien vers la page de découverte. */
function send_star_mail(array $user, array $event, array $admin): bool
{
    $link = abs_url('/star');
    $what = $event['name'];
    $intro = "Le grand tirage des stars de $what vient d'avoir lieu !";
    $rule = "Le principe : chacun a reçu au hasard une « star », une personne de la famille pour qui il prévoit un cadeau un peu plus important cette année. "
        . "Ta star ne sait pas que c'est toi. Et toi, tu ne sais pas encore qui c'est…";
    $hush = 'Chut ! Garde le secret jusqu\'au jour J.';

    $text = "Bonjour {$user['name']} !\n\n$intro\n\n$rule\n\nPour découvrir ta star, clique ici :\n$link\n\n$hush\n\n{$admin['name']}";

    $h = fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $sans = "font-family:'Segoe UI',Helvetica,Arial,sans-serif";
    $serif = "font-family:Georgia,'Times New Roman',serif";
    $stars = '';
    foreach (['#e2c98c', '#ffffff', '#e2c98c', '#ffffff', '#e2c98c', '#ffffff', '#e2c98c'] as $i => $color) {
        $stars .= "<span style=\"color:$color;font-size:" . (10 + ($i % 3) * 4) . "px;padding:0 7px\">&#10022;</span> ";
    }
    $html = "<div style=\"background:#fbf7f0;padding:26px 10px\">"
        . "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" align=\"center\" width=\"100%\" style=\"max-width:560px;margin:0 auto\">"
        . "<tr><td style=\"background:#1f3d33;border-radius:22px 22px 0 0;padding:30px 28px 30px;text-align:center\">"
        . "<div style=\"height:22px;line-height:22px;overflow:hidden\">$stars</div>"
        . '<div style="font-size:54px;line-height:1;margin-top:10px">🌟</div>'
        . "<div style=\"$sans;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#e2c98c;font-weight:bold;margin-top:14px\">" . $h($what) . ' · le tirage des stars</div>'
        . "<div style=\"$serif;font-size:29px;line-height:1.2;color:#ffffff;font-weight:bold;margin-top:8px\">Ta star t'attend, " . $h($user['name']) . ' !</div>'
        . '</td></tr>'
        . "<tr><td style=\"background:#ffffff;border-radius:0 0 22px 22px;padding:28px 30px 30px\">"
        . "<p style=\"margin:0 0 16px;$sans;font-size:17px;line-height:1.6;color:#2e2a25;font-weight:bold\">" . $h($intro) . '</p>'
        . "<p style=\"margin:0 0 26px;$sans;font-size:16px;line-height:1.65;color:#4d4841\">" . $h($rule) . '</p>'
        . "<p style=\"margin:0 0 26px;text-align:center\"><a href=\"" . $h($link) . "\" style=\"display:inline-block;background:#b98f3e;color:#ffffff;text-decoration:none;$sans;font-weight:bold;font-size:18px;padding:16px 36px;border-radius:999px\">Découvrir ma star&nbsp; ✨</a></p>"
        . "<p style=\"margin:0 0 20px;text-align:center;$sans;font-size:15px;color:#b5443b;font-weight:bold\">🤫 " . $h($hush) . '</p>'
        . "<p style=\"margin:0;padding-top:18px;border-top:1px solid #eee6d8;$sans;font-size:14px;line-height:1.6;color:#7d766b\">À très vite,<br>" . $h($admin['name']) . '</p>'
        . '</td></tr>'
        . "<tr><td style=\"padding:18px 10px 0;text-align:center;$sans;font-size:12px;color:#a59d90\"><span style=\"color:#b98f3e\">&#10022;</span> Fait maison, pour la famille <span style=\"color:#b98f3e\">&#10022;</span></td></tr>"
        . '</table></div>';

    $ok = send_mail($user['email'], "🌟 $what : découvre ta star !", $text, $html);
    if ($ok) {
        q('UPDATE star_assignments a JOIN star_draws d ON d.id = a.draw_id SET a.mailed_at = ? WHERE d.event_id = ? AND a.giver_id = ?', [now(), $event['id'], $user['id']]);
    }
    return $ok;
}
