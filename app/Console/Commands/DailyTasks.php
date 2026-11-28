<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Tâche quotidienne, lancée par la tâche planifiée OVH (une fois par jour) :
 *   php artisan makealist:daily
 * Vide ce qui reste dans la file d'e-mails et nettoie les jetons expirés.
 * Les rappels (liste vide à J-45 / J-20, J-10) s'y ajouteront avec le transfert du cœur.
 */
class DailyTasks extends Command
{
    protected $signature = 'makealist:daily';

    protected $description = 'Tâches quotidiennes : file d\'e-mails, nettoyage des jetons (rappels à venir)';

    public function handle(): int
    {
        $this->call('queue:work', ['--stop-when-empty' => true, '--max-time' => 240, '--tries' => 5]);

        $tokens = DB::table('login_tokens')->where('expires_at', '<', now()->subDays(7))->delete();
        $this->call('queue:prune-failed', ['--hours' => 24 * 30]);

        $this->info("Jetons de connexion expirés supprimés : {$tokens}.");

        return self::SUCCESS;
    }
}
