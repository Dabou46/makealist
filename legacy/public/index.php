<?php
declare(strict_types=1);

// Serveur PHP intégré (développement) : laisser passer les fichiers statiques.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';
dispatch();
