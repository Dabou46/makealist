<?php
// Copier ce fichier en config.php et adapter les valeurs.
return [
    'app_name' => 'Liste de cadeaux',

    // Adresse publique du site, sans barre finale (ex. https://cadeaux.example.be).
    // Utilisée dans les e-mails ; obligatoire pour les rappels envoyés par la tâche planifiée.
    'app_url'  => '',

    'timezone' => 'Europe/Brussels',

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'cadeaux',
        'user' => 'root',
        'pass' => '',
    ],

    'mail' => [
        // 'mail' : envoi réel via mail() ; 'log' : écrit dans storage/mail.log (développement).
        'mode' => 'mail',
        'from' => 'noreply@example.be',
    ],

    // true : affiche les erreurs et le lien magique à l'écran. Toujours false en production.
    'debug' => false,
];
