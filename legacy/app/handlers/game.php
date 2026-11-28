<?php
declare(strict_types=1);

function h_badges(): void
{
    $me = require_login();
    $event = current_event();
    if (!$event) {
        redirect('/');
    }
    $hasKids = (bool) q('SELECT 1 FROM guardians WHERE guardian_id = ? LIMIT 1', [$me['id']])->fetch();
    render('badges', ['hasKids' => $hasKids]);
}

/** Secrets dénichés dans la page : le navigateur prévient, le serveur ne retient que les codes connus. */
function h_badge_secret(): void
{
    $me = require_login();
    $event = current_event();
    $code = post_str('code', 40);
    $new = $event && !$event['archived'] && in_array($code, GAME_SECRETS, true) && game_unlock($me, $event, $code);
    header('Content-Type: application/json; charset=utf-8');
    $badge = game_badges()[$code] ?? null;
    echo json_encode($new ? ['icon' => $badge[0], 'name' => $badge[1], 'points' => $badge[3]] : new stdClass(), JSON_UNESCAPED_UNICODE);
}
