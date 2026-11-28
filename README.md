# Makealist

Listes de cadeaux partagées en cercles (famille, amis, collègues), pour tous les événements, avec la surprise
préservée. Successeur de la version familiale « Liste de cadeaux » (xmas.foxlab.be), dont le code de référence est
dans [`legacy/`](legacy/LEGACY.md).

- Contexte, principes non négociables et historique : [`docs/CONTEXTE.md`](docs/CONTEXTE.md)
- Mise en ligne sur l'hébergement mutualisé OVH : [`docs/DEPLOIEMENT-OVH.md`](docs/DEPLOIEMENT-OVH.md)

## Pile

Laravel 13, PHP 8.4 (8.3 minimum), MySQL/MariaDB en ligne, SQLite en local et pour les tests.

## Démarrer en local

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve          # http://localhost:8000
php artisan test           # règles de visibilité et de surprise
```

## Organisation du code

| Dossier | Contenu |
| --- | --- |
| `app/Models` | `User` (comptes et profils enfants), `Circle`, `Event`, `GiftList`, `Item`, `Reservation`, `Thread`, `Message` |
| `app/Domain/Visibility.php` | **Seul** point d'entrée des règles de cloisonnement et de surprise. Toute page, API ou e-mail passe par lui. |
| `app/Domain/ItemRemoval.php` | Retrait d'une envie : même message qu'elle soit réservée ou non, seuls les réservants sont prévenus |
| `app/Policies` | Autorisations Laravel, qui délèguent toutes à `Visibility` |
| `app/Http/Middleware/RunQueueAfterResponse.php` | Envoi des e-mails en attente juste après chaque réponse (pas de processus permanent sur le mutualisé) |
| `app/Console/Commands/DailyTasks.php` | `php artisan makealist:daily`, lancé une fois par jour par OVH (`bin/cron-quotidien.php`) |
| `database/migrations` | Le modèle de données : cercles, événements multi-cercles, listes, envies, réservations, messagerie |
| `tests/Feature/VisibilityTest.php` | Les règles de surprise sur le cas réel : un Noël qui réunit deux familles |

## Modèle de données en bref

- Un **cercle** regroupe des personnes ; une personne peut être dans plusieurs cercles.
- Un **événement** (Noël, anniversaire, mariage, naissance, crémaillère, liste permanente) est ouvert à un ou
  plusieurs cercles. En mode `everyone` chacun a sa liste ; en mode `recipients`, seules les personnes fêtées.
- Une **liste** (`gift_lists`, car `List` est un mot réservé en PHP) appartient à une personne pour un événement.
  Elle naît en brouillon.
- Les **modules** (avent, stars, thème hivernal, jeu) s'activent par événement (`event_modules`) et arrivent en V1.1.

Une liste est visible par ceux qui la gèrent (propriétaire, parents d'un enfant) et, une fois publiée, par les
personnes qui partagent avec son propriétaire au moins un des cercles invités à l'événement. Tous les montants
sont en euros.
