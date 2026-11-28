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
- Lister précisément les fichiers à mettre en ligne après chaque changement.
- Ne jamais versionner `.env` ni aucun identifiant.
- Tests : `php artisan test`.
