<?php
declare(strict_types=1);

// Rappels automatiques — à lancer une fois par jour par la tâche planifiée de l'hébergeur.
// Nécessite 'app_url' dans app/config.php (les liens des e-mails en dépendent).

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

if ((string) config('app_url', '') === '') {
    fwrite(STDERR, "app_url n'est pas défini dans app/config.php\n");
    exit(1);
}

foreach (q('SELECT * FROM events WHERE archived = 0 AND event_date >= ?', [date('Y-m-d')])->fetchAll() as $event) {
    $days = days_until($event['event_date']);

    // Listes vides : un rappel à J-45, un second à J-20.
    if ($days <= 45) {
        $kind = $days <= 20 ? 'vide_20' : 'vide_45';
        $sent = send_empty_list_reminders($event, $kind);
        if ($kind === 'vide_20') {
            // Qui arrive tard ne reçoit pas les deux rappels coup sur coup.
            q('INSERT IGNORE INTO reminder_log (user_id, event_id, kind, sent_at) SELECT id, ?, ?, ? FROM users', [$event['id'], 'vide_45', now()]);
        }
        echo "{$event['name']} : $sent rappel(s) « liste vide » ($kind)\n";
    }

    // J-10 : dernier coup d'œil pour tout le monde.
    if ($days <= 10 && $days > 0) {
        $sent = 0;
        foreach (q('SELECT * FROM users WHERE email IS NOT NULL AND notify_email = 1')->fetchAll() as $user) {
            if (!reminder_claim($user['id'], $event['id'], 'j10')) {
                continue;
            }
            $sent += (int) send_mail(
                $user['email'],
                "{$event['name']} : plus que $days jours",
                "Bonjour {$user['name']},\n\nPlus que $days jours avant {$event['name']}.\n"
                . "Un dernier coup d'œil aux listes, il reste peut-être des envies libres :\n" . abs_url('/') . "\n\n"
                . "Et pour retrouver ce que tu as réservé :\n" . abs_url('/mes-achats')
            );
        }
        echo "{$event['name']} : $sent rappel(s) J-10\n";
    }
}
