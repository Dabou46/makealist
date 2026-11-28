<?php
declare(strict_types=1);

const INVITE_DAYS = 14;

/**
 * Compose le mail d'invitation pour $member : [objet, version texte, version HTML].
 * Mise en page en tableaux et styles en ligne, sans image : c'est ce que les messageries affichent le plus fidèlement.
 */
function build_invitation(array $member, array $admin, string $link): array
{
    $event = current_event();
    $families = array_values(my_families($member['id']));
    $children = q(
        'SELECT u.name FROM guardians g JOIN users u ON u.id = g.child_id WHERE g.guardian_id = ? ORDER BY u.name',
        [$member['id']]
    )->fetchAll(PDO::FETCH_COLUMN);
    $site = abs_url('/');
    $what = $event ? $event['name'] : 'les fêtes';
    $days = $event ? days_until($event['event_date']) : 0;

    $intro = "Ça y est, $what approche… et cette année, on range les e-mails, les tableaux et les « tu as pris quoi, toi, pour Jules ? » « Phil a rempli sa liste ? ». "
        . 'On a maintenant notre petit site de famille, fait maison, rien que pour nous.';
    $steps = [
        ['✏️', 'Tu fais ta liste', "Tes envies, avec le prix, le lien du magasin et tes précisions (taille, couleur…). Le Père Noël n'est pas devin."],
        ['📣', 'Tu la publies quand elle est prête', "Au début, ta liste est un brouillon que toi seul vois : prends ton temps pour la remplir. Quand elle te plaît, clique sur « Publier ma liste » : la famille est prévenue et peut la découvrir. Et rien n'est figé : tu peux continuer à ajouter, modifier ou retirer des envies après."],
        ['🎁', 'Tu choisis quoi offrir', "Tu parcours les listes des autres et tu réserves d'un clic. Tout le monde voit que c'est pris : fini les doublons."],
        ['🤫', 'La surprise reste entière', 'Sur ta propre liste, tu ne vois jamais qui a réservé quoi. Promis, même en trichant.'],
    ];
    $bonus = 'Et pour patienter : des succès de lutin à débloquer'
        . (advent_exists($event) ? ", un calendrier de l'avent en décembre" : '')
        . ' et quelques secrets bien cachés.';
    $scope = 'Tu y retrouveras ' . implode(' et ', $families) . '.';
    if ($children) {
        $scope .= ' Tu pourras aussi remplir et publier la liste de ' . implode(' et ', $children) . '.';
    }
    $after = 'Ce lien est rien que pour toi (ne le transfère pas). Il est valable ' . INVITE_DAYS . " jours et ne sert qu'une fois. "
        . "Pour revenir ensuite, pas de mot de passe à retenir : va sur $site, indique ton adresse {$member['email']} et un nouveau lien arrive dans ta boîte.";
    $ps = "P.-S. du lutin : une liste publiée tôt, c'est une famille détendue en décembre.";

    // ---- Version texte
    $text = "Bonjour {$member['name']} !\n\n$intro\n\nComment ça marche ?\n";
    foreach ($steps as $i => [, $title, $body]) {
        $text .= ($i + 1) . ". $title — $body\n";
    }
    $text .= "\n$bonus\n\n$scope\n\nPour entrer dans l'atelier, clique ici :\n$link\n\n$after\n"
        . ($days > 0 ? "\nPlus que $days jours avant le " . date_fr($event['event_date']) . " !\n" : '')
        . "\nÀ très vite,\n{$admin['name']}\n\n$ps";

    // ---- Version HTML
    $h = fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $sans = "font-family:'Segoe UI',Helvetica,Arial,sans-serif";
    $serif = "font-family:Georgia,'Times New Roman',serif";
    $lights = '';
    foreach (array_merge(...array_fill(0, 6, ['#b5443b', '#b98f3e', '#2f6b52'])) as $color) {
        $lights .= "<span style=\"color:$color;font-size:13px;padding:0 9px\">&#9679;</span> ";
    }
    $tones = ['#e9f1eb', '#f8f0dc', '#f9eae7', '#e8eef5'];
    $rows = '';
    foreach ($steps as $i => [$icon, $title, $body]) {
        $rows .= '<tr>'
            . "<td width=\"62\" valign=\"top\" style=\"padding:0 0 18px\"><div style=\"width:48px;height:48px;line-height:48px;border-radius:24px;background:{$tones[$i]};text-align:center;font-size:23px\">$icon</div></td>"
            . "<td valign=\"top\" style=\"padding:0 0 18px;$sans;font-size:15px;line-height:1.55;color:#4d4841\">"
            . "<div style=\"$serif;font-size:18px;font-weight:bold;color:#2e2a25;margin-bottom:2px\">" . $h($title) . '</div>' . $h($body) . '</td>'
            . '</tr>';
    }
    $countdown = $days > 0
        ? "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" align=\"center\" style=\"margin:0 auto 26px\"><tr>"
            . "<td style=\"background:#b5443b;color:#ffffff;$serif;font-size:24px;font-weight:bold;padding:10px 18px;border-radius:14px 0 0 14px\">J-$days</td>"
            . "<td style=\"background:#f9eae7;color:#8c2f28;$sans;font-size:14px;padding:10px 18px;border-radius:0 14px 14px 0\">avant le " . $h(date_fr($event['event_date'])) . '</td>'
            . '</tr></table>'
        : '';

    $html = "<div style=\"background:#fbf7f0;padding:26px 10px\">"
        . "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" align=\"center\" width=\"100%\" style=\"max-width:560px;margin:0 auto\">"
        // En-tête
        . "<tr><td style=\"background:#2f6b52;border-radius:22px 22px 0 0;padding:34px 28px 28px;text-align:center\">"
        . '<div style="font-size:46px;line-height:1">🎄</div>'
        . "<div style=\"$sans;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#cfe3d7;font-weight:bold;margin-top:12px\">" . $h($what) . ' · la liste de cadeaux</div>'
        . "<div style=\"$serif;font-size:30px;line-height:1.2;color:#ffffff;font-weight:bold;margin-top:8px\">Bonjour " . $h($member['name']) . ' !</div>'
        . '</td></tr>'
        // Guirlande : sur écran étroit les points en trop passent à la ligne et sont masqués, sans élargir le mail.
        . "<tr><td style=\"background:#ffffff;padding:10px 0 0\"><div style=\"height:18px;line-height:18px;overflow:hidden;text-align:center\">$lights</div></td></tr>"
        // Corps
        . "<tr><td style=\"background:#ffffff;border-radius:0 0 22px 22px;padding:22px 30px 32px\">"
        . "<p style=\"margin:0 0 26px;$sans;font-size:16px;line-height:1.65;color:#2e2a25\">" . $h($intro) . '</p>'
        . "<p style=\"margin:0 0 16px;$serif;font-size:13px;letter-spacing:1.5px;text-transform:uppercase;color:#b5443b;font-weight:bold\">Comment ça marche ?</p>"
        . "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\" width=\"100%\">$rows</table>"
        . "<p style=\"margin:4px 0 22px;$sans;font-size:15px;line-height:1.6;color:#7d766b;font-style:italic\">" . $h($bonus) . '</p>'
        . "<div style=\"background:#f8f0dc;border-radius:16px;padding:16px 20px;margin:0 0 28px;$sans;font-size:15px;line-height:1.55;color:#5c4a1e\">🏡&nbsp; " . $h($scope) . '</div>'
        . $countdown
        . "<p style=\"margin:0 0 12px;text-align:center\"><a href=\"" . $h($link) . "\" style=\"display:inline-block;background:#2f6b52;color:#ffffff;text-decoration:none;$sans;font-weight:bold;font-size:18px;padding:16px 36px;border-radius:999px\">Entrer dans l'atelier&nbsp; 🎁</a></p>"
        . "<p style=\"margin:0 0 26px;text-align:center;$sans;font-size:13px;color:#7d766b\">Pas de compte à créer, pas de mot de passe.</p>"
        . "<p style=\"margin:0 0 24px;padding-top:20px;border-top:1px solid #eee6d8;$sans;font-size:13px;line-height:1.6;color:#7d766b\">" . $h($after) . '</p>'
        . "<p style=\"margin:0 0 14px;$sans;font-size:16px;line-height:1.6;color:#2e2a25\">À très vite,<br><span style=\"$serif;font-size:20px;font-weight:bold\">" . $h($admin['name']) . '</span></p>'
        . "<p style=\"margin:0;$sans;font-size:14px;line-height:1.6;color:#7d766b\">🧝 " . $h($ps) . '</p>'
        . '</td></tr>'
        . "<tr><td style=\"padding:18px 10px 0;text-align:center;$sans;font-size:12px;color:#a59d90\"><span style=\"color:#b98f3e\">&#10022;</span> Fait maison, pour la famille <span style=\"color:#b98f3e\">&#10022;</span></td></tr>"
        . '</table></div>';

    return ["{$admin['name']} t'invite à préparer $what 🎄", $text, $html];
}

/** Envoie l'invitation avec un lien de connexion personnel. L'envoi n'est noté que si le mail est parti. */
function send_invitation(array $member, array $admin): bool
{
    [$subject, $text, $html] = build_invitation($member, $admin, create_login_link($member['id'], INVITE_DAYS * 24 * 60));
    if (!send_mail($member['email'], $subject, $text, $html)) {
        return false;
    }
    q_auto('INSERT INTO invitations (user_id, sent_by, sent_at) VALUES (?, ?, ?)', [$member['id'], $admin['id'], now()]);
    return true;
}

/** Pourquoi ce membre ne peut pas être invité, ou null si tout va bien. */
function invitation_blocker(array $member): ?string
{
    if ($member['is_child'] || !$member['email']) {
        return "{$member['name']} n'a pas de compte : sa liste est gérée par un adulte.";
    }
    if (!my_families($member['id'])) {
        return "{$member['name']} n'est dans aucune famille : ajoute-le d'abord à une famille, sinon il ne verrait aucune liste.";
    }
    return null;
}

/** user_id => [last => date du dernier envoi, count => nombre d'envois] */
function invitation_stats(): array
{
    $stats = [];
    foreach (q_auto('SELECT user_id, MAX(sent_at) AS last, COUNT(*) AS n FROM invitations GROUP BY user_id')->fetchAll() as $row) {
        $stats[$row['user_id']] = ['last' => $row['last'], 'count' => (int) $row['n']];
    }
    return $stats;
}
