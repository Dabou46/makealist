<?php
declare(strict_types=1);

function config(string $key, mixed $default = null): mixed
{
    static $config;
    $config ??= require APP_DIR . '/config.php';
    return $config[$key] ?? $default;
}

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $d = config('db');
        $pdo = new PDO(
            "mysql:host={$d['host']};port={$d['port']};dbname={$d['name']};charset=utf8mb4",
            $d['user'],
            $d['pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

/** Requête préparée (paramètres positionnels uniquement). */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function marks(array $values): string
{
    return implode(',', array_fill(0, count($values), '?'));
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------------------------------------------- URLs

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Préfixe si l'application est installée dans un sous-dossier. */
function base_path(): string
{
    static $base;
    if ($base === null) {
        $base = PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli'
            ? ''
            : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }
    return $base;
}

function url(string $path = '/'): string
{
    return base_path() . $path;
}

function abs_url(string $path = '/'): string
{
    $app = (string) config('app_url', '');
    if ($app !== '') {
        return rtrim($app, '/') . $path;
    }
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

// ---------------------------------------------------------------- Cookies, flash, CSRF

function put_cookie(string $name, string $value, int $expires = 0): void
{
    setcookie($name, $value, [
        'expires'  => $expires,
        'path'     => base_path() . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if ($value === '') {
        unset($_COOKIE[$name]);
    } else {
        $_COOKIE[$name] = $value;
    }
}

function flash(string $type, string $message, string $link = ''): void
{
    put_cookie('lc_flash', base64_encode(json_encode(compact('type', 'message', 'link'))));
}

function take_flash(): ?array
{
    $raw = $_COOKIE['lc_flash'] ?? '';
    if ($raw === '') {
        return null;
    }
    put_cookie('lc_flash', '', 1);
    $data = json_decode((string) base64_decode($raw, true), true);
    return is_array($data) && isset($data['type'], $data['message']) ? $data : null;
}

function csrf_token(): string
{
    $token = $_COOKIE['lc_csrf'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        $token = bin2hex(random_bytes(16));
        put_cookie('lc_csrf', $token);
    }
    return $token;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $cookie = $_COOKIE['lc_csrf'] ?? '';
    $sent = $_POST['_csrf'] ?? '';
    if ($cookie === '' || !is_string($sent) || !hash_equals($cookie, $sent)) {
        fail(400, 'Le formulaire a expiré. Reviens en arrière, recharge la page et réessaie.');
    }
}

// ---------------------------------------------------------------- Rendu

function render(string $view, array $vars = [], int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; img-src * data:; frame-ancestors 'none'");
    header('Cache-Control: no-store');

    $me = me();
    $event = $me ? current_event() : null;
    $unread = $me ? (int) q('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL', [$me['id']])->fetchColumn() : 0;
    $flash = take_flash();
    $newBadges = $me && $event ? game_sync($me, $event) : [];
    csrf_token();

    extract($vars);
    ob_start();
    require APP_DIR . "/views/$view.php";
    $content = ob_get_clean();
    require APP_DIR . '/views/layout.php';
    exit;
}

function fail(int $status, string $message): never
{
    $installed = false;
    try {
        $installed = install_done();
    } catch (Throwable) {
    }
    if (!$installed) {
        http_response_code($status);
        exit(e($message));
    }
    render('error', ['title' => $status === 404 ? 'Page introuvable' : 'Oups', 'message' => $message], $status);
}

function not_found(): never
{
    fail(404, "Cette page n'existe pas (ou plus).");
}

function forbidden(): never
{
    fail(403, "Tu n'as pas accès à cette page.");
}

// ---------------------------------------------------------------- Formatage

function parse_price(mixed $raw): ?float
{
    $s = str_replace([' ', "\u{a0}", "\u{202f}", '€'], '', trim((string) $raw));
    $s = str_replace(',', '.', $s);
    if ($s === '' || !is_numeric($s)) {
        return null;
    }
    $v = round((float) $s, 2);
    return $v >= 0 && $v < 1000000 ? $v : null;
}

function eur(mixed $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $v = (float) $value;
    $decimals = abs($v - round($v)) < 0.005 ? 0 : 2;
    return number_format($v, $decimals, ',', "\u{202f}") . "\u{a0}€";
}

function date_fr(string $date): string
{
    $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $t = strtotime($date);
    $day = (int) date('j', $t);
    return ($day === 1 ? '1er' : $day) . ' ' . $months[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function days_until(string $date): int
{
    return (int) round((strtotime($date) - strtotime(date('Y-m-d'))) / 86400);
}

function clean_url(mixed $raw): ?string
{
    $u = trim((string) $raw);
    if ($u === '') {
        return null;
    }
    if (!preg_match('~^https?://~i', $u)) {
        $u = 'https://' . $u;
    }
    return filter_var($u, FILTER_VALIDATE_URL) && mb_strlen($u) <= 2000 ? $u : null;
}

function post_str(string $key, int $max = 255): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

// ---------------------------------------------------------------- Installation et routage

/** Crée les tables manquantes (toutes les instructions sont en IF NOT EXISTS). */
function run_schema(): void
{
    foreach (explode(";\n", str_replace("\r", '', file_get_contents(ROOT_DIR . '/database/schema.sql'))) as $sql) {
        $sql = trim(preg_replace('/^--.*$/m', '', $sql));
        if ($sql !== '') {
            db()->exec($sql);
        }
    }
}

function install_done(): bool
{
    static $done;
    if ($done === null) {
        try {
            $done = (bool) q('SELECT 1 FROM users LIMIT 1')->fetch();
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { // autre chose qu'une table absente
                throw $e;
            }
            $done = false;
        }
    }
    return $done;
}

function routes(): array
{
    return [
        ['GET',  '/installation', 'h_install_form'],
        ['POST', '/installation', 'h_install'],

        ['GET',  '/connexion', 'h_login_form'],
        ['POST', '/connexion', 'h_login_send'],
        ['GET',  '/connexion/lien', 'h_login_confirm'],
        ['POST', '/connexion/lien', 'h_login_do'],
        ['POST', '/deconnexion', 'h_logout'],

        ['GET',  '/', 'h_home'],
        ['POST', '/edition/(\d+)', 'h_event_switch'],
        ['POST', '/notifications/lues', 'h_notifs_read'],
        ['POST', '/preferences', 'h_prefs'],

        ['GET',  '/liste/(\d+)', 'h_list'],
        ['POST', '/liste/(\d+)/publier', 'h_list_publish'],
        ['GET',  '/liste/(\d+)/reprendre', 'h_import_form'],
        ['POST', '/liste/(\d+)/reprendre', 'h_import'],

        ['GET',  '/envie/nouvelle', 'h_item_new'],
        ['GET',  '/envie/(\d+)/modifier', 'h_item_edit'],
        ['POST', '/envie', 'h_item_save'],
        ['POST', '/envie/(\d+)/supprimer', 'h_item_delete'],
        ['POST', '/envie/(\d+)/reserver', 'h_reserve'],
        ['POST', '/envie/(\d+)/liberer', 'h_release'],
        ['POST', '/envie/(\d+)/complet', 'h_group_toggle'],
        ['POST', '/reservation/(\d+)/achete', 'h_purchased'],
        ['GET',  '/mes-achats', 'h_purchases'],
        ['GET',  '/api/apercu', 'h_preview'],
        ['GET',  '/succes', 'h_badges'],
        ['POST', '/succes/secret', 'h_badge_secret'],

        ['GET',  '/avent', 'h_advent'],
        ['GET',  '/avent/(\d+)', 'h_advent_day'],
        ['POST', '/avent/(\d+)/ouvrir', 'h_advent_open'],
        ['GET',  '/avent/photo/(\d+)', 'h_advent_photo'],
        ['GET',  '/admin/avent', 'h_admin_advent'],
        ['POST', '/admin/avent', 'h_admin_advent_add'],
        ['POST', '/admin/avent/(\d+)/supprimer', 'h_admin_advent_delete'],

        ['GET',  '/admin', 'h_admin'],
        ['POST', '/admin/edition', 'h_admin_event_save'],
        ['POST', '/admin/edition/(\d+)/archiver', 'h_admin_event_archive'],
        ['POST', '/admin/famille', 'h_admin_family_save'],
        ['GET',  '/admin/membre/nouveau', 'h_admin_member_form'],
        ['GET',  '/admin/membre/(\d+)', 'h_admin_member_form'],
        ['POST', '/admin/membre', 'h_admin_member_save'],
        ['POST', '/admin/membre/(\d+)/lien', 'h_admin_member_link'],
        ['POST', '/admin/membre/(\d+)/inviter', 'h_admin_member_invite'],
        ['GET',  '/admin/membre/(\d+)/invitation', 'h_admin_member_invite_preview'],
        ['POST', '/admin/inviter-tous', 'h_admin_invite_all'],
        ['POST', '/admin/membre/(\d+)/supprimer', 'h_admin_member_delete'],
        ['POST', '/admin/rappel', 'h_admin_remind'],

        ['GET',  '/messages', 'h_messages'],
        ['POST', '/messages', 'h_message_new'],
        ['GET',  '/messages/(\d+)', 'h_thread'],
        ['POST', '/messages/(\d+)', 'h_thread_reply'],
        ['POST', '/envie/(\d+)/question', 'h_item_question'],

        ['GET',  '/star', 'h_star'],
        ['POST', '/star/vu', 'h_star_seen'],
        ['GET',  '/admin/reservations', 'h_admin_reservations'],
        ['GET',  '/admin/classement', 'h_admin_leaderboard'],
        ['GET',  '/admin/stars', 'h_admin_stars'],
        ['POST', '/admin/stars', 'h_admin_stars_run'],
        ['POST', '/admin/stars/(\d+)/renvoyer', 'h_admin_stars_resend'],
        ['POST', '/admin/stars/annuler', 'h_admin_stars_cancel'],
    ];
}

function dispatch(): never
{
    $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $path = '/' . trim($path, '/');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // Site déclaré en https dans la configuration : on n'y répond jamais en clair.
    if (str_starts_with((string) config('app_url', ''), 'https://')) {
        if (!is_https()) {
            $query = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
            header('Location: ' . rtrim(config('app_url'), '/') . $path . $query, true, $method === 'GET' ? 301 : 307);
            exit;
        }
        header('Strict-Transport-Security: max-age=15552000');
    }

    if ($method === 'POST') {
        csrf_check();
    }
    if (!install_done() && $path !== '/installation') {
        redirect('/installation');
    }
    foreach (routes() as [$m, $pattern, $handler]) {
        if ($m === $method && preg_match('~^' . $pattern . '$~', $path, $match)) {
            $handler(...array_map('intval', array_slice($match, 1)));
            exit;
        }
    }
    not_found();
}

/** Petites icônes au trait, dans la couleur du texte. */
function icon(string $name): string
{
    $paths = [
        'gift'     => '<rect x="3" y="8" width="18" height="13" rx="2"/><path d="M12 8v13M3 12h18M12 8c-1.5-3.5-6-4-6-1.5S10 8 12 8zm0 0c1.5-3.5 6-4 6-1.5S14 8 12 8z"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16v4zM14 6l4 4"/>',
        'trash'    => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'check'    => '<path d="M5 12l5 5 9-10"/>',
        'chat'     => '<path d="M4 5h16v11H10l-6 4V5z"/><path d="M8 9.5h8M8 12.5h5"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.5 3-5.5 6.5-5.5s6 2 6.5 5.5M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c2 .7 3.2 2.5 3.5 5.2"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? '') . '</svg>';
}
