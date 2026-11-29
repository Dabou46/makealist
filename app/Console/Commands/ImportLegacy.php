<?php

namespace App\Console\Commands;

use App\Domain\LegacyImport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Reprise des données de xmas.foxlab.be (marche à suivre : docs/IMPORT-2026.md).
 *
 *   php artisan makealist:import-legacy            essai à blanc : tout est lu et calculé, rien n'est gardé
 *   php artisan makealist:import-legacy --write    import réel (relançable : met à jour sans doublon)
 *   --event=1 --event=2                            limiter à certaines éditions (toutes par défaut)
 *
 * La base source est la connexion « legacy » (LEGACY_DB_* dans le .env) ; elle n'est que lue.
 */
class ImportLegacy extends Command
{
    protected $signature = 'makealist:import-legacy
        {--write : Enregistrer pour de bon (sans cette option, essai à blanc)}
        {--event=* : Identifiant d\'une édition de la version familiale à reprendre (toutes par défaut)}
        {--source=legacy : Connexion de la base de la version familiale}
        {--timezone=Europe/Brussels : Fuseau horaire des dates de la version familiale}';

    protected $description = 'Importe les données de la version familiale (xmas.foxlab.be) : membres, familles, listes, réservations, messages';

    public function handle(): int
    {
        try {
            $source = DB::connection($this->option('source'));
            $source->getPdo();
        } catch (Throwable $e) {
            $this->error('Impossible de lire la base de la version familiale : '.$e->getMessage());
            $this->line('Vérifie LEGACY_DB_HOST, LEGACY_DB_DATABASE, LEGACY_DB_USERNAME et LEGACY_DB_PASSWORD dans le .env.');

            return self::FAILURE;
        }

        $events = array_map('intval', $this->option('event')) ?: null;
        $write = (bool) $this->option('write');
        $this->info($write ? 'Import réel.' : 'Essai à blanc : rien ne sera enregistré (ajouter --write pour importer).');

        DB::beginTransaction();
        try {
            $report = (new LegacyImport($source, $this->option('timezone')))->run($events);
            $write ? DB::commit() : DB::rollBack();
        } catch (Throwable $e) {
            DB::rollBack();
            $this->error('Import interrompu, rien n\'a été enregistré : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Données', 'Lues', 'Nouvelles'], collect($report)
            ->map(fn ($n, $what) => [$what, $n[0], $n[1]])->values()->all());
        $this->info($write ? 'Import terminé.' : 'Essai à blanc terminé : rien n\'a été enregistré.');

        return self::SUCCESS;
    }
}
