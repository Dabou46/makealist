<?php

namespace App\Console\Commands;

use App\Domain\Reminders;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Tâche quotidienne, lancée par la tâche planifiée OVH (une fois par jour) :
 *   php artisan makealist:daily
 * Met en file les rappels des événements datés (App\Domain\Reminders), vide la file d'e-mails
 * et nettoie les jetons expirés.
 */
class DailyTasks extends Command
{
    protected $signature = 'makealist:daily';

    protected $description = 'Tâches quotidiennes : rappels, file d\'e-mails, nettoyage des jetons';

    public function handle(Reminders $reminders): int
    {
        $this->info('Rappels mis en file : '.$reminders->run().'.');
        $this->call('queue:work', ['--stop-when-empty' => true, '--max-time' => 240, '--tries' => 5]);

        $tokens = DB::table('login_tokens')->where('expires_at', '<', now()->subDays(7))->delete();
        $this->call('queue:prune-failed', ['--hours' => 24 * 30]);

        $this->info("Jetons de connexion expirés supprimés : {$tokens}.");

        return self::SUCCESS;
    }
}
