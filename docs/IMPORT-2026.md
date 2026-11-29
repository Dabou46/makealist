# Import des données 2026 (xmas.foxlab.be → Makealist)

La commande `php artisan makealist:import-legacy` lit directement la base MySQL de la version familiale et recopie
ses données dans Makealist. Elle ne fait que **lire** la base de xmas.foxlab.be : la version familiale continue de
fonctionner normalement pendant et après l'import.

## Ce qui est repris

| Version familiale | Makealist |
|---|---|
| Membres (nom, e-mail, préférence d'e-mail, dernière visite) | Comptes ; un compte déjà créé dans Makealist avec le même e-mail est retrouvé, il garde son nom |
| Enfants et leurs parents | Profils enfants gérés (sans e-mail), mêmes parents |
| Familles | Cercles de type « famille » ; les gestionnaires deviennent organisateurs |
| Droits « Qui offre quoi » et « classement » | Les mêmes droits, dans chacun des cercles du gestionnaire concerné |
| Éditions (« Noël 2026 ») | Événements Noël ouverts à toutes les familles, modules Noël activés |
| Publication des listes | Brouillon, publiée ou masquée (publiée puis dépubliée), date d'annonce |
| Envies et idées secrètes | Envies (prix en euros, lien, photo, niveau) ; pas de niveau sur une idée secrète ; les envies retirées restent retirées |
| Réservations et parts de cadeau commun | Les mêmes ; « acheté » prend la date de la réservation (la version familiale ne datait pas l'achat) |
| Messagerie | Fils (anonymes ou non), messages, lectures |
| Rappels déjà envoyés | Notés, pour ne pas être renvoyés |

**Pas repris** : sessions et liens de connexion (chacun se reconnecte par lien magique avec son e-mail),
notifications du site, historique des invitations, calendrier de l'avent, tirage des stars et jeu des lutins
(ces modules arrivent pour Noël 2027).

Les dates de la version familiale sont en heure de Bruxelles ; elles sont converties en UTC comme le reste de Makealist.

## Quand le lancer

Noël 2026 se joue encore sur xmas.foxlab.be. L'import peut être **relancé autant de fois que nécessaire** :
chaque ligne est retrouvée par son identifiant d'origine, rien n'est créé en double, et une réservation annulée
entre-temps sur xmas.foxlab.be est retirée de Makealist.

1. **Maintenant** : un import d'essai pour vérifier que tout est là (voir plus bas).
2. **Après Noël**, quand plus personne n'utilise xmas.foxlab.be : un dernier import, qui devient la référence
   pour la bêta de janvier et la reprise des listes en 2027.

Entre les deux, ne pas modifier dans Makealist les listes 2026 importées : pour ce qui vient de xmas.foxlab.be,
la source fait foi et le dernier import écrase ces modifications. Ce qui a été créé directement dans Makealist
(autres cercles, autres événements) n'est jamais touché.

## Marche à suivre en production (SSH sur OVH)

Prérequis : cette PR fusionnée et le run « Déploiement OVH » vert (il a déjà passé la migration
`2026_11_29_000200_add_legacy_ids_to_messaging`).

1. **Se connecter** en SSH et aller dans le dossier de Makealist (`OVH_DEPLOY_PATH`) :
   ```
   cd <dossier makealist>
   ```
2. **Ajouter les accès à la base de xmas.foxlab.be** à la fin du `.env` de Makealist. Les valeurs sont celles
   de la section `db` de `app/config.php` de la version familiale (sur le serveur, jamais dans le dépôt) :
   ```
   LEGACY_DB_HOST=...          # 'host' (sur OVH, de la forme xxxxx.mysql.db)
   LEGACY_DB_PORT=3306
   LEGACY_DB_DATABASE=...      # 'name'
   LEGACY_DB_USERNAME=...      # 'user'
   LEGACY_DB_PASSWORD=...      # 'pass'
   ```
   Puis recharger la configuration (le déploiement la met en cache) :
   ```
   php artisan config:cache
   ```
3. **Sauvegarder la base de Makealist** avant le premier import (valeurs `DB_*` du `.env`) :
   ```
   mysqldump -h <DB_HOST> -u <DB_USERNAME> -p <DB_DATABASE> > ~/makealist-avant-import.sql
   ```
4. **Essai à blanc** : tout est lu et calculé, rien n'est enregistré. Le tableau affiche, pour chaque type de
   donnée, le nombre de lignes lues et le nombre qui seraient créées :
   ```
   php artisan makealist:import-legacy
   ```
   Si la base ne répond pas, la commande le dit et rien n'est touché.
5. **Import réel**, si les nombres sont cohérents :
   ```
   php artisan makealist:import-legacy --write
   ```
   Tout se fait en une seule transaction : en cas d'erreur, rien n'est enregistré.
6. **Vérifier** sur https://makealist.foxlab.be en se connectant avec son e-mail : ses cercles, l'événement
   Noël 2026, sa liste (sans les réservations ni les idées secrètes) et celles des autres.
7. **Retirer les accès** `LEGACY_DB_*` du `.env` une fois l'import final fait, puis `php artisan config:cache`.

Options utiles :
- `--event=1` (répétable) : ne reprendre que certaines éditions (identifiants de la table `events` de la version
  familiale). Par défaut, toutes.
- `--timezone=Europe/Brussels` : fuseau des dates de la version familiale (celui de son `config.php`).

### Si la base de xmas.foxlab.be n'est pas joignable depuis Makealist

C'est le cas si les deux sites ne sont pas sur le même hébergement OVH. Alors : exporter la base de
xmas.foxlab.be depuis phpMyAdmin (ou `mysqldump`), la charger dans une base vide de l'hébergement de Makealist,
et mettre les accès de cette base dans les `LEGACY_DB_*`. La suite est identique.

### Revenir en arrière

Restaurer la sauvegarde de l'étape 3 :
```
mysql -h <DB_HOST> -u <DB_USERNAME> -p <DB_DATABASE> < ~/makealist-avant-import.sql
```

## Pour le développement

Le code est dans `app/Domain/LegacyImport.php` (correspondances) et `app/Console/Commands/ImportLegacy.php`
(commande). Les tests, sur une base familiale fictive, sont dans `tests/Feature/LegacyImportTest.php` ; ils
vérifient aussi que les règles de surprise tiennent sur les données importées.
