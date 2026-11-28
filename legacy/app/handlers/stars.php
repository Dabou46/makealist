<?php
declare(strict_types=1);

/** Page de découverte de sa star (lien de l'e-mail). */
function h_star(): void
{
    $me = require_login();
    $event = current_event();
    // Pour qui ne participe pas, cette page n'existe pas : la notion de star lui reste invisible.
    $star = my_star($me['id'], $event) ?? not_found();
    render('star', ['star' => $star]);
}

/** Le navigateur signale que l'animation a été jouée : la star est découverte. */
function h_star_seen(): void
{
    $me = require_login();
    $draw = star_draw(current_event());
    if ($draw) {
        q('UPDATE star_assignments SET revealed_at = ? WHERE draw_id = ? AND giver_id = ? AND revealed_at IS NULL', [now(), $draw['id'], $me['id']]);
    }
    header('Content-Type: application/json; charset=utf-8');
    echo '{}';
}

// ---------------------------------------------------------------- Gestion

function h_admin_stars(): void
{
    require_admin();
    $event = current_event() ?? not_found();
    $draw = star_draw($event);
    $families = q('SELECT fu.user_id, f.id, f.name FROM family_user fu JOIN families f ON f.id = fu.family_id ORDER BY f.name')->fetchAll();
    $familiesOf = [];
    foreach ($families as $f) {
        $familiesOf[$f['user_id']][$f['id']] = $f['name'];
    }
    // Volontairement sans l'attribution : seul l'état (e-mail envoyé, star découverte) est visible.
    $participants = $draw ? q(
        'SELECT u.id, u.name, u.email, a.mailed_at, a.revealed_at FROM star_assignments a JOIN users u ON u.id = a.giver_id
         WHERE a.draw_id = ? ORDER BY u.name',
        [$draw['id']]
    )->fetchAll() : [];
    render('admin_stars', [
        'draw'         => $draw,
        'eligible'     => star_eligible(),
        'familiesOf'   => $familiesOf,
        'families'     => q('SELECT * FROM families ORDER BY name')->fetchAll(),
        'participants' => $participants,
    ]);
}

function h_admin_stars_run(): void
{
    $me = require_admin();
    $event = open_event_or_fail();
    if (star_draw($event)) {
        flash('err', 'Le tirage a déjà eu lieu pour cette édition. Annule-le d\'abord pour en relancer un.');
        redirect('/admin/stars');
    }
    $eligible = array_column(star_eligible(), 'id');
    $ids = array_values(array_unique(array_intersect(array_map('intval', (array) ($_POST['people'] ?? [])), $eligible)));
    if (count($ids) < STAR_MIN) {
        flash('err', 'Sélectionne au moins ' . STAR_MIN . ' personnes pour que le tirage reste une surprise.');
        redirect('/admin/stars');
    }
    [$count, $sent] = run_star_draw($event, $me, $ids);
    flash($sent === $count ? 'party' : 'err', $sent === $count
        ? "Tirage effectué ! Les $count participants ont reçu leur e-mail."
        : "Tirage effectué pour $count participants, mais seulement $sent e-mail(s) sont partis. Renvoie-les depuis cette page.");
    redirect('/admin/stars');
}

function h_admin_stars_resend(int $userId): void
{
    $me = require_admin();
    $event = current_event();
    $user = find_user($userId);
    if (!$user || !my_star($userId, $event)) {
        not_found();
    }
    $ok = send_star_mail($user, $event, $me);
    flash($ok ? 'ok' : 'err', $ok ? "E-mail du tirage renvoyé à {$user['name']}." : "L'e-mail n'a pas pu partir vers {$user['email']}.");
    redirect('/admin/stars');
}

function h_admin_stars_cancel(): void
{
    require_admin();
    $event = open_event_or_fail();
    q_auto('DELETE FROM star_draws WHERE event_id = ?', [$event['id']]);
    flash('ok', 'Tirage annulé. Tu peux en lancer un nouveau (les participants recevront un nouvel e-mail).');
    redirect('/admin/stars');
}
