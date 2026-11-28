<?php

/*
 * Point d'entrée de la tâche planifiée OVH (« Tâches planifiées - Cron » dans l'espace client).
 * OVH exécute un fichier PHP et non une commande : ce fichier lance `php artisan makealist:daily`.
 */
$_SERVER['argv'] = $argv = ['artisan', 'makealist:daily'];
$_SERVER['argc'] = $argc = 2;

require __DIR__.'/../artisan';
