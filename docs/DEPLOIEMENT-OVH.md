# Mise en ligne sur l'hébergement mutualisé OVH

Cible de développement : **makealist.foxlab.be**, sur le mutualisé OVH (accès SSH, une tâche planifiée par jour).
makealist.be est réservé pour plus tard.

## Contraintes du mutualisé et réponses choisies

| Contrainte | Réponse |
| --- | --- |
| Pas de processus permanent (`queue:work`) | Les e-mails sont mis en file d'attente en base, puis envoyés juste après chaque réponse (`RunQueueAfterResponse`). Un envoi raté est retenté à la visite suivante. |
| Une seule tâche planifiée par jour | `bin/cron-quotidien.php` lance `php artisan makealist:daily` : reste de la file, nettoyage des jetons, puis les rappels. |
| Le cron OVH exécute un fichier PHP, pas une commande | D'où `bin/cron-quotidien.php`. |
| PHP 8.3 cassé par le correctif OVH du 21/10/2026 | PHP 8.4, déclaré dans `.ovhconfig`. |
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
   php -v                     # doit afficher 8.4 (sinon vérifier .ovhconfig)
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

## Chaque mise en ligne

```sh
cd ~/makealist
php artisan down
git pull
php composer.phar install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```
