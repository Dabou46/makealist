<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hébergement mutualisé OVH : pas de processus permanent et une seule tâche planifiée par jour.
 * Les e-mails sont mis en file d'attente (en base) puis envoyés juste après la réponse, quand la page
 * est déjà affichée. Un envoi raté reste dans la file et sera retenté à la visite suivante.
 */
class RunQueueAfterResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (config('queue.default') !== 'database' || ! config('makealist.queue_after_response', true)) {
            return;
        }
        // Un seul vidage à la fois, pour ne pas multiplier les processus PHP sur le mutualisé.
        $lock = Cache::lock('queue-after-response', 60);
        if (! $lock->get()) {
            return;
        }
        try {
            Artisan::call('queue:work', [
                '--stop-when-empty' => true,
                '--max-jobs' => 10,
                '--max-time' => 20,
                '--tries' => 5,
                '--backoff' => 60,
            ]);
        } finally {
            $lock->release();
        }
    }
}
