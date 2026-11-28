<?php
declare(strict_types=1);

define('ROOT_DIR', dirname(__DIR__));
define('APP_DIR', __DIR__);

// Les erreurs fatales (fichier manquant ou tronqué après un envoi FTP, faute de syntaxe…) échappent au
// gestionnaire d'exceptions : on les note quand même dans storage/error.log, avec le fichier en cause.
register_shutdown_function(function (): void {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        @file_put_contents(
            ROOT_DIR . '/storage/error.log',
            '[' . date('c') . "] ERREUR FATALE : {$err['message']} ({$err['file']}:{$err['line']})\n\n",
            FILE_APPEND
        );
    }
});

if (!is_file(APP_DIR . '/config.php')) {
    http_response_code(500);
    exit('Configuration manquante : copier app/config.sample.php en app/config.php.');
}

require APP_DIR . '/lib/core.php';
require APP_DIR . '/lib/auth.php';
require APP_DIR . '/lib/domain.php';
require APP_DIR . '/lib/mailer.php';
require APP_DIR . '/lib/preview.php';
require APP_DIR . '/lib/game.php';
require APP_DIR . '/lib/advent.php';
require APP_DIR . '/lib/invite.php';
require APP_DIR . '/lib/publish.php';
require APP_DIR . '/lib/announce.php';
require APP_DIR . '/lib/stars.php';
require APP_DIR . '/lib/messages.php';
require APP_DIR . '/lib/permissions.php';
foreach (glob(APP_DIR . '/handlers/*.php') as $file) {
    require $file;
}

date_default_timezone_set(config('timezone', 'Europe/Brussels'));
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');

set_exception_handler(function (Throwable $e): void {
    @file_put_contents(
        ROOT_DIR . '/storage/error.log',
        '[' . date('c') . '] ' . $e . "\n\n",
        FILE_APPEND
    );
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
    $message = 'Une erreur est survenue. Réessaie dans un instant.';
    try {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    } catch (Throwable) {
        $message = 'Connexion à la base de données impossible. Vérifie les paramètres dans app/config.php.';
    }
    if (config('debug')) {
        $message .= ' — ' . $e->getMessage();
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Erreur</title><p style="font-family:sans-serif;padding:2rem">'
        . e($message) . '</p>';
    exit;
});
