# Mise en ligne sur l'hébergement mutualisé OVH

Cible de développement : **makealist.foxlab.be**, sur le mutualisé OVH (accès SSH, une tâche planifiée par jour).
makealist.be est réservé pour plus tard.

## Contraintes du mutualisé et réponses choisies

| Contrainte | Réponse |
| --- | --- |
| Pas de processus permanent (`queue:work`) | Les e-mails sont mis en file d'attente en base, puis envoyés juste après chaque réponse (`RunQueueAfterResponse`). Un envoi raté est retenté à la visite suivante. |
| Une seule tâche planifiée par jour | `bin/cron-quotidien.php` lance `php artisan makealist:daily` : reste de la file, nettoyage des jetons, puis les rappels. |
| Le cron OVH exécute un fichier PHP, pas une commande | D'où `bin/cron-quotidien.php`. |
| PHP 8.3 cassé par le correctif OVH du 21/10/2026 | PHP 8.4, déclaré dans `.ovhconfig` **et** `public/.ovhconfig` : OVH lit celui du dossier racine du multisite (`public/`) ; sans lui, le site tourne avec la version PHP par défaut et répond 500 avant que Laravel puisse journaliser. |
| Pas de service d'e-mail transactionnel pour l'instant | SMTP d'OVH via la couche e-mail de Laravel ; changer de service = changer `MAIL_*` dans `.env`. |
| Erreurs fatales PHP invisibles dans la version familiale | Laravel les journalise dans `storage/logs/laravel.log`. |

## Première installation

1. **Multisite** (espace client OVH › Hébergements › Multisite) : faire pointer `makealist.foxlab.be` sur le
   dossier `makealist/public` (et non `makealist`), avec SSL activé.
2. **Base de données** : créer une base MySQL dans l'espace client, noter hôte, nom, utilisateur, mot de passe.
3. **Code**, en SSH :
   ```sh
   cd ~
   git clone https://github.com/Dabou46/makealist.git makealist
   cd makealist
   php -v                     # doit afficher 8.4 en SSH (la version web, elle, vient de public/.ovhconfig)
   curl -sS https://getcomposer.org/installer | php
   php composer.phar install --no-dev --optimize-autoloader
   cp .env.example .env
   php artisan key:generate
   ```
   Si l'accès GitHub depuis OVH pose problème, `composer install --no-dev` peut être lancé en local et le dossier
   `vendor/` envoyé par FTP avec le reste.
4. **`.env`** (jamais versionné), à compléter à la main :
   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://makealist.foxlab.be
   DB_CONNECTION=mysql
   DB_HOST=…            # hôte donné par OVH
   DB_DATABASE=…
   DB_USERNAME=…
   DB_PASSWORD=…
   MAIL_MAILER=smtp
   MAIL_SCHEME=smtps
   MAIL_HOST=ssl0.ovh.net
   MAIL_PORT=465
   MAIL_USERNAME=bonjour@makealist.foxlab.be
   MAIL_PASSWORD=…
   MAIL_FROM_ADDRESS=bonjour@makealist.foxlab.be
   ```
5. **Base** : `php artisan migrate --force`
6. **Tâche planifiée** (espace client › Hébergements › Tâches planifiées - Cron) : script
   `makealist/bin/cron-quotidien.php`, langage PHP 8.4, une fois par jour (par exemple à 6 h), journal par e-mail
   en cas d'erreur.

## Chaque mise en ligne : automatique

Le workflow `.github/workflows/deploy.yml` s'exécute à chaque push sur `main` (donc à chaque PR fusionnée), et à la
demande depuis l'onglet Actions (« Déploiement OVH » › Run workflow). Il :

1. lance les tests ; s'ils échouent, rien n'est mis en ligne ;
2. prépare `vendor/` avec `composer install --no-dev --optimize-autoloader` sur GitHub ;
3. met le site en maintenance, envoie les fichiers par `rsync` en SSH (sans `.env`, `storage/`, `legacy/`, `tests/`) ;
4. lance `php artisan migrate --force`, vide les caches (`optimize:clear`), met en cache les routes seulement, et
   remet le site en ligne (même si une étape a échoué).

**Jamais de `config:cache` ni de `view:cache` sur le mutualisé** : le chemin du site vu en SSH n'est pas celui vu par
le serveur web. Un cache de configuration fige les chemins SSH (journaux, vues compilées, cache) ; le site répond
alors 500 sans rien écrire dans `storage/logs` (constaté le 30/11/2026, réglé par `php artisan config:clear`).

OVH n'a jamais besoin d'accéder au dépôt : plus de deploy key ni de webhook. Le déploiement Git du manager OVH
et le webhook GitHub doivent être retirés pour ne pas écraser les fichiers en parallèle.

### Mise en place (une seule fois)

1. **Clé SSH dédiée**, sur votre ordinateur (pas de phrase de passe, elle ne sert qu'à GitHub) :
   ```sh
   ssh-keygen -t ed25519 -f makealist-deploy -N "" -C "github-actions makealist"
   ```
   Ajouter le contenu de `makealist-deploy.pub` à la fin de `~/.ssh/authorized_keys` sur OVH (en SSH :
   `mkdir -p ~/.ssh && chmod 700 ~/.ssh`, coller la ligne, puis `chmod 600 ~/.ssh/authorized_keys`).
2. **Empreinte du serveur** (facultatif) : sans secret `OVH_KNOWN_HOSTS`, le workflow la lit à chaque déploiement
   (`ssh-keyscan`). Pour la figer, lancer sur votre ordinateur `ssh-keyscan ssh.clusterXXX.hosting.ovh.net` et
   coller la sortie dans ce secret.
3. **Secrets GitHub** (dépôt › Settings › Secrets and variables › Actions › New repository secret) :

   | Secret | Valeur |
   | --- | --- |
   | `OVH_SSH_HOST` | serveur SSH, par exemple `ssh.cluster0XX.hosting.ovh.net` |
   | `OVH_SSH_USER` | identifiant SSH/FTP OVH |
   | `OVH_SSH_KEY` | contenu complet du fichier privé `makealist-deploy` |
   | `OVH_DEPLOY_PATH` | dossier du site depuis la racine SSH, par exemple `makealist` |
   | `OVH_KNOWN_HOSTS` | facultatif : sortie de la commande `ssh-keyscan` de l'étape 2 |

   Mêmes noms que pour les autres applications déployées sur OVH.

   Variable facultative (onglet Variables) : `OVH_PHP`, si `php -v` en SSH n'affiche pas 8.4
   (par exemple `/usr/local/php8.4/bin/php`).
4. Supprimer ensuite les fichiers `makealist-deploy*` de votre ordinateur, ou les ranger avec vos accès.

La première installation (`.env`, base, multisite pointant sur `makealist/public`) reste manuelle : le workflow
s'arrête avec un message clair s'il ne trouve pas de `.env` sur OVH.

## Mise en ligne à la main (secours)

```sh
cd ~/makealist
php artisan down
git pull
php composer.phar install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan route:cache
php artisan up
```

