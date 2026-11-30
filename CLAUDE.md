# Makealist — consignes pour Claude

- Toujours répondre en français.
- Lire `docs/CONTEXTE.md` (principes non négociables, § 2) et `legacy/LEGACY.md` avant tout travail de conception.
  `legacy/` est la version familiale, gardée comme référence : ne jamais l'exécuter ni la déployer.
- Toute règle de visibilité ou de surprise passe par `app/Domain/Visibility.php` et a son test dans
  `tests/Feature/VisibilityTest.php`. Les données interdites ne sont même pas chargées.
- Hébergement : mutualisé OVH (`docs/DEPLOIEMENT-OVH.md`) : pas de processus permanent, une tâche planifiée par jour.
- Montants en euros uniquement.
- Après toute modification visible : vérifier dans le navigateur en grand écran et à 375 px de large, corriger ce qui
  est mal aligné, montrer une capture. Dire ce qui a été vérifié et ce qui ne l'a pas été.
- Lister précisément les fichiers modifiés après chaque changement (mise en ligne automatique à la fusion, voir plus bas).
- Ne jamais versionner `.env` ni aucun identifiant.
- Tests : `php artisan test`.

## Déploiement standard sur OVH mutualisé (identique pour tous les projets)

Section générique : la copier telle quelle dans chaque nouveau projet hébergé sur le mutualisé OVH.
Modèle de référence : `.github/workflows/deploy.yml` et `docs/DEPLOIEMENT-OVH.md` du dépôt makealist.

- **Mise en ligne = fusion sur `main`.** Un workflow GitHub Actions `.github/workflows/deploy.yml` se déclenche à chaque
  push sur `main` (et à la demande, `workflow_dispatch`) : tests d'abord (échec = rien n'est envoyé), dépendances
  préparées sur GitHub (`composer install --no-dev --optimize-autoloader`), mode maintenance, envoi par `rsync` en SSH,
  puis sur le serveur migrations, `optimize:clear` + `route:cache` et remise en ligne (même si une étape échoue).
- **Jamais de `config:cache` ni de `view:cache` sur le mutualisé OVH** : le chemin vu en SSH diffère de celui du
  site web, le cache fige les chemins SSH et le site répond 500 sans journal. Remède : `php artisan config:clear`.
- **Jamais** le déploiement Git du manager OVH, ni webhook GitHub → OVH, ni deploy key : OVH n'accède jamais au dépôt
  (qui peut rester privé).
- **Secrets GitHub, mêmes noms partout** (Settings › Secrets and variables › Actions) :
  `OVH_SSH_HOST`, `OVH_SSH_USER`, `OVH_SSH_KEY` (clé privée dédiée, sa clé publique dans `~/.ssh/authorized_keys`
  sur OVH), `OVH_DEPLOY_PATH` (dossier du site depuis la racine SSH). Facultatifs : `OVH_KNOWN_HOSTS` (empreinte du
  serveur, sinon lue par `ssh-keyscan`) et la variable `OVH_PHP` (binaire PHP si `php` en SSH n'est pas la bonne
  version). Le workflow vérifie leur présence et nomme ceux qui manquent.
- **Jamais envoyés ni écrasés** : `.env`, `storage/`, `.git/`, `.github/`, `tests/`, et tout dossier de référence
  non déployable. Le `.env` est posé à la main une seule fois sur le serveur ; sans lui, le workflow s'arrête.
- **Première installation manuelle**, une fois par projet : multisite pointé sur `<dossier>/public` avec SSL, base
  MySQL, `.env`, clé SSH, secrets, version PHP dans `.ovhconfig` **et** `public/.ovhconfig` (OVH lit celui du dossier racine du multisite ; sinon
  erreur 500 sans rien dans `storage/logs`), tâche planifiée quotidienne si besoin.
- **Erreur 500 sans `storage/logs/laravel.log`** : la panne est avant Laravel (version PHP web, `vendor/` absent,
  droits). Regarder les journaux d'erreurs du manager OVH (Statistiques et logs), pas seulement `storage/logs`.
- Après un changement : donner le lien de la PR, puis vérifier le run « Déploiement OVH » après la fusion et dire
  s'il est vert. Lister les fichiers modifiés ; rien n'est à envoyer à la main.
