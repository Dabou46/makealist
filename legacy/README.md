# Liste de cadeaux

Listes d'envies familiales : chacun remplit sa liste, les autres réservent sans que l'intéressé le voie.
PHP 8.1+ (sans framework, sans dépendance), MySQL ou MariaDB.

## Règles

- **Familles** : une personne peut appartenir à plusieurs familles. On ne voit que les listes des gens avec qui on partage une famille.
- **Une liste par personne et par édition**, visible dans toutes ses familles. La réservation est donc commune : pas de doublon entre familles.
- **Surprise** : sur sa propre liste, on ne voit ni les réservations ni les idées secrètes. Le serveur ne charge même pas ces données (`load_items()` dans `app/lib/domain.php`).
- **Brouillon puis publication** : une liste n'est visible des autres qu'une fois publiée par son auteur (`app/lib/publish.php`).
  Il peut la masquer à nouveau ; les réservations sont conservées et restent visibles dans « Mes achats » de ceux qui les ont faites.
  Les idées secrètes des autres restent visibles entre eux même sur une liste en brouillon.
- **Enfants** : pas de compte ; leur liste est gérée par un ou plusieurs adultes, qui voient les réservations.
- **Cadeau commun** : plusieurs personnes participent ; un participant le marque complet.
- **Envie modifiée ou retirée après réservation** : ceux qui l'avaient réservée sont prévenus (accueil + e-mail). L'envie retirée reste visible dans « Mes achats ».
- **Reprise d'une ancienne édition** : on choisit soi-même quoi recopier ; le site ne dit jamais ce qui a été offert.

## Le jeu des lutins

Succès personnels, niveau et mot du jour : tout est dans `app/lib/game.php`.

- Les succès sont calculés depuis les données à chaque page et restent acquis une fois débloqués (table `achievements`, par édition).
- **Ils ne sont visibles que par leur propriétaire, et il n'y a pas de classement** : le niveau de quelqu'un trahirait ses réservations.
- Ajouter un succès : une ligne dans `game_badges()` et sa condition dans `game_earned()`.
- Secrets (spoilers !) : trois clics sur une étoile du pied de page font neiger ; taper `renard` n'importe où appelle le renard.
  Ajouter un secret : son code dans `GAME_SECRETS`, sa ligne dans `game_badges()`, son déclencheur dans `public/assets/app.js`.

## Calendrier de l'avent

24 cases du 1er au 24 décembre de l'année de l'édition (`app/lib/advent.php`). Une case ne s'ouvre jamais avant sa date,
mais on peut rattraper les jours manqués.

- Chaque case a un petit mot intégré (`advent_words()`), modifiable dans le code.
- **Gestion > Calendrier de l'avent** : ajouter des photos et des messages par case, pour tout le monde ou pour une seule famille.
- Les photos sont rangées dans `storage/advent/` (hors du web) et servies après contrôle : connexion, famille, date de la case.
  Le dossier `storage/` doit être accessible en écriture sur le serveur.
- Tester hors saison en local : `'fake_today' => '2026-12-05'` dans `app/config.php` (sans effet si `debug` vaut `false`).

## Développement local (Windows)

```
powershell -ExecutionPolicy Bypass -File .dev\start.ps1
```

puis http://localhost:8090. Les e-mails ne partent pas : ils sont écrits dans `storage/mail.log`, et le lien de connexion
s'affiche directement à l'écran (`debug` à `true`). `.dev\reset.ps1` vide la base pour repartir de `/installation`.

## Mise en ligne (hébergement mutualisé, ex. OVH)

1. Créer une base MySQL et un sous-domaine (ex. `cadeaux.mondomaine.be`) **dont le dossier racine est `public/`**.
   Les dossiers `app/`, `storage/`, `database/`, `bin/` ne doivent pas être accessibles depuis le web.
2. Envoyer tout le projet par FTP, **sauf** `.dev/` et `app/config.php`.
3. Copier `app/config.sample.php` en `app/config.php` et renseigner : base de données, `app_url`, `mail.from`
   (une adresse du domaine, autorisée dans son SPF), `debug` à `false`.
4. Activer HTTPS sur le sous-domaine, puis ouvrir le site : la page `/installation` crée les tables et le premier compte.
5. Tâche planifiée (une fois par jour) pour les rappels : `bin/cron.php`.
   Rappels « liste vide » à J-45 et J-20, rappel général à J-10 ; chacun n'est envoyé qu'une fois.

Si les e-mails n'arrivent pas : dans **Gestion**, le bouton « Lien de connexion » crée un lien valable 7 jours à envoyer
soi-même (WhatsApp, SMS). Les refus de `mail()` sont notés dans `storage/error.log`.

## Structure

```
public/            racine web : index.php (contrôleur frontal), .htaccess, assets/
app/lib/           core (routes, rendu, CSRF), auth (liens magiques, sessions), domain (droits, envies, rappels),
                   mailer, preview (remplissage depuis l'URL d'un shop)
app/handlers/      une fonction par page ou action
app/views/         gabarits HTML
database/schema.sql
bin/cron.php       rappels automatiques
storage/           journaux (mail.log en développement, error.log)
```

Ajouter une page : une ligne dans `routes()` (`app/lib/core.php`), une fonction `h_…` dans `app/handlers/`, une vue.

## Tirage des stars

Gestion > Tirage des stars (`app/lib/stars.php`) : on coche les participants (adultes avec une adresse e-mail, toutes familles
confondues, au moins 3), puis on lance le tirage. Chacun reçoit au hasard une « star » pour qui il prévoit un plus beau cadeau.

- Attribution en un seul grand cercle : personne ne se tire soi-même, et jamais deux personnes l'une pour l'autre.
- Chaque participant reçoit un e-mail (sans le nom) menant à `/star`, où un paquet animé révèle sa star.
- Ensuite : bandeau sur l'accueil, étiquette « Ta star » sur sa carte et rappel en haut de sa liste.
- Si la star est d'une autre famille, son « lutin » peut quand même voir sa liste (`can_view()`).
- **Les attributions ne sont affichées nulle part dans la gestion**, même pour l'admin : seulement qui a reçu l'e-mail
  et qui a découvert sa star. Un tirage peut être annulé puis relancé.

## Messagerie

`app/lib/messages.php` : un fil relie celui qui écrit (anonyme par défaut, « Un lutin anonyme ») et le destinataire
(pour un enfant, ce sont ses parents qui lisent et répondent).

- **Question sur une envie** (« Une question ? » sur la carte) : la question et les réponses s'affichent sous l'envie pour
  toute la famille, pour éviter les questions en double. Pas de question possible sur une idée secrète.
- **Message général** (« Écrire à… » en haut d'une liste) : privé entre les deux côtés.
- Page `/messages` avec les fils et les non-lus (pastille dans le menu) ; e-mail à chaque nouveau message, sans jamais
  révéler le nom d'un auteur anonyme.

## Qui offre quoi (vue privée d'un gestionnaire)

Droit `see_reservations`, accordé membre par membre dans sa fiche (Gestion > Modifier), et seulement à un gestionnaire.
Page `/admin/reservations` (`app/handlers/overview.php`) : qui a réservé quoi, par liste ou par personne qui offre.
**La propre liste du titulaire en est entièrement exclue** (envies et idées secrètes), et les listes en brouillon
n'y montrent que les envies déjà réservées.
