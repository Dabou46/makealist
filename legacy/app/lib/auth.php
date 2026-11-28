<?php
declare(strict_types=1);

const SESSION_DAYS = 90;

/** Utilisateur connecté, ou null. */
function me(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    $token = $_COOKIE['lc_session'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $hash = hash('sha256', $token);
    $row = q(
        'SELECT u.*, s.expires_at AS session_expires FROM sessions s JOIN users u ON u.id = s.user_id
         WHERE s.token_hash = ? AND s.expires_at > ?',
        [$hash, now()]
    )->fetch();
    if (!$row) {
        return null;
    }
    // Prolongation glissante, au plus une écriture par jour.
    if (strtotime($row['session_expires']) < time() + (SESSION_DAYS - 1) * 86400) {
        $expires = time() + SESSION_DAYS * 86400;
        q('UPDATE sessions SET expires_at = ? WHERE token_hash = ?', [date('Y-m-d H:i:s', $expires), $hash]);
        put_cookie('lc_session', $token, $expires);
        // Sert de « dernière visite » dans la gestion des membres (précision : la journée).
        q('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $row['id']]);
    }
    return $user = $row;
}

function require_login(): array
{
    if ($me = me()) {
        return $me;
    }
    // On retient la page demandée (ex. lien « Voir la liste » d'un e-mail) pour y revenir après la connexion.
    $path = substr((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), strlen(base_path()));
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && preg_match('~^/[a-z0-9/-]*$~', $path) && $path !== '/') {
        put_cookie('lc_next', $path, time() + 3600);
    }
    redirect('/connexion');
}

function require_admin(): array
{
    $me = require_login();
    if (!$me['is_admin']) {
        forbidden();
    }
    return $me;
}

function start_session(int $userId): void
{
    $token = bin2hex(random_bytes(32));
    $expires = time() + SESSION_DAYS * 86400;
    q(
        'INSERT INTO sessions (token_hash, user_id, expires_at, created_at) VALUES (?, ?, ?, ?)',
        [hash('sha256', $token), $userId, date('Y-m-d H:i:s', $expires), now()]
    );
    q('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $userId]);
    q('DELETE FROM sessions WHERE expires_at < ?', [now()]);
    put_cookie('lc_session', $token, $expires);
}

function end_session(): void
{
    $token = $_COOKIE['lc_session'] ?? '';
    if (is_string($token) && $token !== '') {
        q('DELETE FROM sessions WHERE token_hash = ?', [hash('sha256', $token)]);
    }
    put_cookie('lc_session', '', 1);
}

/** Crée un lien magique à usage unique et renvoie son URL absolue. */
function create_login_link(int $userId, int $minutes): string
{
    $token = bin2hex(random_bytes(32));
    q(
        'INSERT INTO login_tokens (user_id, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?)',
        [$userId, hash('sha256', $token), date('Y-m-d H:i:s', time() + $minutes * 60), now()]
    );
    q('DELETE FROM login_tokens WHERE expires_at < ?', [date('Y-m-d H:i:s', time() - 7 * 86400)]);
    return abs_url('/connexion/lien?t=' . $token);
}

function find_login_token(mixed $token): ?array
{
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $row = q(
        'SELECT * FROM login_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
        [hash('sha256', $token), now()]
    )->fetch();
    return $row ?: null;
}
