<?php
declare(strict_types=1);

// ---------------------------------------------------------------- Installation (premier lancement)

function h_install_form(): void
{
    if (install_done()) {
        redirect('/');
    }
    $year = (int) date('Y') + (date('md') > '1225' ? 1 : 0);
    render('install', ['errors' => [], 'old' => ['event' => "Noël $year", 'date' => "$year-12-25"]]);
}

function h_install(): void
{
    if (install_done()) {
        redirect('/');
    }
    $old = [
        'name'    => post_str('name', 80),
        'email'   => mb_strtolower(post_str('email', 190)),
        'family1' => post_str('family1', 80),
        'family2' => post_str('family2', 80),
        'event'   => post_str('event', 80),
        'date'    => post_str('date', 10),
    ];
    $errors = [];
    if ($old['name'] === '') {
        $errors[] = 'Indique ton prénom.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse e-mail invalide.';
    }
    if ($old['family1'] === '') {
        $errors[] = 'Donne un nom à ta famille.';
    }
    if ($old['event'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['date'])) {
        $errors[] = "Indique le nom et la date de l'édition.";
    }
    if ($errors) {
        render('install', compact('errors', 'old'), 422);
    }

    run_schema();

    q('INSERT INTO users (name, email, is_admin, created_at) VALUES (?, ?, 1, ?)', [$old['name'], $old['email'], now()]);
    $userId = (int) db()->lastInsertId();
    foreach ([$old['family1'], $old['family2']] as $family) {
        if ($family !== '') {
            q('INSERT INTO families (name) VALUES (?)', [$family]);
            q('INSERT INTO family_user (family_id, user_id) VALUES (?, ?)', [(int) db()->lastInsertId(), $userId]);
        }
    }
    q('INSERT INTO events (name, event_date, created_at) VALUES (?, ?, ?)', [$old['event'], $old['date'], now()]);

    start_session($userId);
    flash('ok', "C'est installé ! Ajoute maintenant les membres de tes familles.");
    redirect('/admin');
}

// ---------------------------------------------------------------- Connexion par lien magique

function h_login_form(): void
{
    if (me()) {
        redirect('/');
    }
    render('login', ['sent' => false, 'devLink' => null]);
}

function h_login_send(): void
{
    $email = mb_strtolower(post_str('email', 190));
    $devLink = null;
    $user = $email !== '' ? q('SELECT * FROM users WHERE email = ?', [$email])->fetch() : null;
    if ($user) {
        $recent = (int) q(
            'SELECT COUNT(*) FROM login_tokens WHERE user_id = ? AND created_at > ?',
            [$user['id'], date('Y-m-d H:i:s', time() - 3600)]
        )->fetchColumn();
        if ($recent < 5) {
            $link = create_login_link($user['id'], 30);
            send_mail(
                $user['email'],
                'Ton lien de connexion',
                "Bonjour {$user['name']},\n\nClique sur ce lien pour te connecter (valable 30 minutes, une seule fois) :\n\n$link\n\n"
                . "Si tu n'as rien demandé, ignore simplement ce message."
            );
            if (config('debug')) {
                $devLink = $link;
            }
        }
    }
    // Même réponse que l'adresse soit connue ou non.
    render('login', ['sent' => true, 'devLink' => $devLink]);
}

/** Le lien ne connecte pas directement : les antivirus de messagerie le visitent et le consommeraient. */
function h_login_confirm(): void
{
    $token = $_GET['t'] ?? '';
    if (!find_login_token($token)) {
        render('login_link', ['token' => null], 410);
    }
    render('login_link', ['token' => $token]);
}

function h_login_do(): void
{
    $row = find_login_token($_POST['t'] ?? '');
    if (!$row) {
        render('login_link', ['token' => null], 410);
    }
    q('UPDATE login_tokens SET used_at = ? WHERE id = ?', [now(), $row['id']]);
    start_session($row['user_id']);
    $next = $_COOKIE['lc_next'] ?? '';
    put_cookie('lc_next', '', 1);
    redirect(is_string($next) && preg_match('~^/[a-z0-9/-]*$~', $next) ? $next : '/');
}

function h_logout(): void
{
    end_session();
    redirect('/connexion');
}
