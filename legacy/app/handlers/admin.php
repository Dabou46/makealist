<?php
declare(strict_types=1);

function h_admin(): void
{
    require_admin();
    $members = q('SELECT * FROM users ORDER BY name')->fetchAll();
    $families = q('SELECT * FROM families ORDER BY name')->fetchAll();
    $links = q('SELECT fu.user_id, f.name FROM family_user fu JOIN families f ON f.id = fu.family_id ORDER BY f.name')->fetchAll();
    $familiesOf = [];
    foreach ($links as $l) {
        $familiesOf[$l['user_id']][] = $l['name'];
    }
    render('admin', [
        'members'    => $members,
        'families'   => $families,
        'familiesOf' => $familiesOf,
        'invites'    => invitation_stats(),
        'events'     => q('SELECT * FROM events ORDER BY event_date DESC')->fetchAll(),
        'emptyCount' => ($ev = current_event()) ? count(empty_list_targets($ev)) : 0,
    ]);
}

function h_admin_event_save(): void
{
    require_admin();
    $name = post_str('name', 80);
    $date = post_str('date', 10);
    if ($name === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        flash('err', "Indique le nom et la date de l'édition.");
    } else {
        q('INSERT INTO events (name, event_date, created_at) VALUES (?, ?, ?)', [$name, $date, now()]);
        put_cookie('lc_event', '', 1);
        flash('ok', "Édition « $name » créée.");
    }
    redirect('/admin');
}

function h_admin_event_archive(int $id): void
{
    require_admin();
    q('UPDATE events SET archived = 1 - archived WHERE id = ?', [$id]);
    put_cookie('lc_event', '', 1);
    redirect('/admin');
}

function h_admin_family_save(): void
{
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $name = post_str('name', 80);
    if ($name === '') {
        flash('err', 'Donne un nom à la famille.');
    } elseif ($id) {
        q('UPDATE families SET name = ? WHERE id = ?', [$name, $id]);
        flash('ok', 'Famille renommée.');
    } else {
        q('INSERT INTO families (name) VALUES (?)', [$name]);
        flash('ok', "Famille « $name » créée.");
    }
    redirect('/admin');
}

function h_admin_member_form(int $id = 0): void
{
    require_admin();
    $member = $id ? (find_user($id) ?? not_found()) : ['id' => 0, 'name' => '', 'email' => '', 'is_admin' => 0, 'is_child' => 0];
    member_form($member, [], null, null);
}

function member_form(array $member, array $errors, ?array $familyIds, ?array $guardianIds): never
{
    $id = $member['id'];
    render('admin_member', [
        'member'      => $member,
        'errors'      => $errors,
        'families'    => q('SELECT * FROM families ORDER BY name')->fetchAll(),
        'adults'      => q('SELECT id, name FROM users WHERE is_child = 0 AND id <> ? ORDER BY name', [$id])->fetchAll(),
        'familyIds'   => $familyIds ?? q('SELECT family_id FROM family_user WHERE user_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN),
        'guardianIds' => $guardianIds ?? q('SELECT guardian_id FROM guardians WHERE child_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN),
        'deletable'   => $id && !q('SELECT 1 FROM items WHERE owner_id = ? OR created_by = ? UNION SELECT 1 FROM reservations WHERE user_id = ? LIMIT 1', [$id, $id, $id])->fetch(),
    ], $errors ? 422 : 200);
}

function h_admin_member_save(): void
{
    $me = require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id && !find_user($id)) {
        not_found();
    }
    $isChild = isset($_POST['is_child']) ? 1 : 0;
    $member = [
        'id'       => $id,
        'name'     => post_str('name', 80),
        'email'    => $isChild ? '' : mb_strtolower(post_str('email', 190)),
        'is_child' => $isChild,
        // On ne peut pas se retirer soi-même le rôle d'administrateur.
        'is_admin' => !$isChild && (isset($_POST['is_admin']) || $id === $me['id']) ? 1 : 0,
    ];
    $familyIds = array_map('intval', (array) ($_POST['families'] ?? []));
    $guardianIds = $isChild ? array_map('intval', (array) ($_POST['guardians'] ?? [])) : [];

    $errors = [];
    if ($member['name'] === '') {
        $errors[] = 'Indique un prénom.';
    }
    if (!$isChild && !filter_var($member['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Adresse e-mail invalide (elle sert à se connecter). Pour un enfant sans compte, coche « Enfant ».";
    } elseif (!$isChild && q('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$member['email'], $id])->fetch()) {
        $errors[] = 'Cette adresse e-mail est déjà utilisée par un autre membre.';
    }
    if ($isChild && !$guardianIds) {
        $errors[] = 'Choisis au moins un adulte qui gère la liste de cet enfant.';
    }
    if ($errors) {
        member_form($member, $errors, $familyIds, $guardianIds);
    }

    user_permissions($id); // crée la table des droits si besoin, avant la transaction (une création de table la clôturerait)
    db()->beginTransaction();
    $email = $isChild ? null : $member['email'];
    if ($id) {
        q('UPDATE users SET name = ?, email = ?, is_child = ?, is_admin = ? WHERE id = ?', [$member['name'], $email, $isChild, $member['is_admin'], $id]);
    } else {
        q('INSERT INTO users (name, email, is_child, is_admin, created_at) VALUES (?, ?, ?, ?, ?)', [$member['name'], $email, $isChild, $member['is_admin'], now()]);
        $id = (int) db()->lastInsertId();
    }
    q('DELETE FROM family_user WHERE user_id = ?', [$id]);
    foreach (array_unique($familyIds) as $familyId) {
        q('INSERT INTO family_user (family_id, user_id) SELECT id, ? FROM families WHERE id = ?', [$id, $familyId]);
    }
    q('DELETE FROM guardians WHERE child_id = ?', [$id]);
    foreach (array_unique($guardianIds) as $guardianId) {
        q('INSERT INTO guardians (child_id, guardian_id) SELECT ?, id FROM users WHERE id = ? AND is_child = 0 AND id <> ?', [$id, $guardianId, $id]);
    }
    if ($isChild) {
        q('DELETE FROM sessions WHERE user_id = ?', [$id]);
    }
    q('DELETE FROM user_permissions WHERE user_id = ?', [$id]);
    foreach ($isChild ? [] : array_intersect((array) ($_POST['perms'] ?? []), array_keys(PERMISSIONS)) as $perm) {
        q('INSERT INTO user_permissions (user_id, permission) VALUES (?, ?)', [$id, $perm]);
    }
    db()->commit();

    flash('ok', "{$member['name']} : enregistré.");
    redirect('/admin');
}

/** Lien de connexion à transmettre soi-même (WhatsApp, SMS) si l'e-mail n'arrive pas. */
function h_admin_member_link(int $id): void
{
    require_admin();
    $member = find_user($id) ?? not_found();
    if ($member['is_child']) {
        fail(400, "Un enfant n'a pas de compte : sa liste est gérée par ses parents.");
    }
    flash('link', "Lien de connexion pour {$member['name']} — valable 7 jours, une seule fois :", create_login_link($id, 7 * 24 * 60));
    redirect('/admin');
}

function h_admin_member_invite(int $id): void
{
    $me = require_admin();
    $member = find_user($id) ?? not_found();
    if ($why = invitation_blocker($member)) {
        flash('err', $why);
    } elseif (send_invitation($member, $me)) {
        flash('ok', "Invitation envoyée à {$member['name']} ({$member['email']}).");
    } else {
        flash('err', "L'e-mail n'a pas pu partir vers {$member['email']}. Utilise « Lien de connexion » pour lui transmettre un lien toi-même.");
    }
    redirect('/admin');
}

/** Aperçu du mail d'invitation tel que ce membre le recevrait, sans rien envoyer (le lien y est factice). */
function h_admin_member_invite_preview(int $id): void
{
    $me = require_admin();
    $member = find_user($id) ?? not_found();
    if ($why = invitation_blocker($member)) {
        fail(400, $why);
    }
    [$subject, , $html] = build_invitation($member, $me, abs_url('/connexion'));
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>Aperçu de l\'invitation</title></head><body style="margin:0;background:#fbf7f0">'
        . '<p style="margin:0;padding:12px 16px;background:#2e2a25;color:#fff;font:14px \'Segoe UI\',Arial,sans-serif">Aperçu — rien n\'est envoyé. '
        . 'Objet : <strong>' . e($subject) . '</strong> · <a href="' . url('/admin') . '" style="color:#e2c98c">Retour à la gestion</a></p>'
        . $html . '</body></html>';
}

/** Invite d'un coup tous les membres qui ne l'ont jamais été. */
function h_admin_invite_all(): void
{
    $me = require_admin();
    $stats = invitation_stats();
    $sent = 0;
    $failed = [];
    foreach (q('SELECT * FROM users WHERE is_child = 0 AND email IS NOT NULL AND id <> ? ORDER BY name', [$me['id']])->fetchAll() as $member) {
        if (isset($stats[$member['id']]) || $member['last_login_at'] || invitation_blocker($member)) {
            continue;
        }
        send_invitation($member, $me) ? $sent++ : $failed[] = $member['name'];
    }
    if ($failed) {
        flash('err', "$sent invitation(s) envoyée(s). Échec pour : " . implode(', ', $failed) . '.');
    } else {
        flash('ok', $sent ? "$sent invitation(s) envoyée(s)." : "Personne à inviter : tout le monde l'a déjà été.");
    }
    redirect('/admin');
}

function h_admin_member_delete(int $id): void
{
    $me = require_admin();
    $used = q('SELECT 1 FROM items WHERE owner_id = ? OR created_by = ? UNION SELECT 1 FROM reservations WHERE user_id = ? LIMIT 1', [$id, $id, $id])->fetch();
    if ($id === $me['id'] || $used) {
        flash('err', 'Ce membre a déjà des envies ou des réservations : retire-le plutôt de ses familles.');
    } else {
        q('DELETE FROM users WHERE id = ?', [$id]);
        flash('ok', 'Membre supprimé.');
    }
    redirect('/admin');
}

function h_admin_remind(): void
{
    require_admin();
    $event = open_event_or_fail();
    $sent = send_empty_list_reminders($event);
    flash('ok', $sent ? "Rappel envoyé à $sent personne(s)." : "Personne à relancer : toutes les listes sont commencées.");
    redirect('/admin');
}
