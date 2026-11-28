# Makealist — contexte hérité de la version familiale

Note de passation rédigée à la fin de la session de développement de la version familiale (oct.–nov. 2026),
pour que le Projet Makealist reparte avec tout l'historique utile. Le code de référence est dans `legacy/`,
et `legacy/LEGACY.md` en donne l'inventaire fichier par fichier.

## 1. D'où l'on part

Chaque Noël, la famille de David (et celle de sa compagne, deux familles séparées) faisait ses listes d'envies
dans des fichiers que sa compagne centralisait et redistribuait à la main. La version familiale, en ligne sur
https://xmas.foxlab.be, a remplacé ce circuit. Elle a été testée par sa compagne puis utilisée par la famille.

**Objectif Makealist** : une plateforme ouverte à tous, généraliste (pas seulement Noël), sur makealist.be
(développement : makealist.foxlab.be), **sans rien perdre de ce qui a été construit pour Noël**. Des retours de la
famille arriveront après Noël et viendront l'améliorer.

## 2. Principes non négociables (validés au fil des échanges)

1. **La surprise avant tout.** Sur sa propre liste, on ne voit jamais ce qui est réservé ni les idées secrètes.
   C'est appliqué côté serveur (les données ne sont même pas chargées), pas seulement masqué à l'affichage.
2. **Rien ne doit trahir une réservation, même indirectement** :
   - pas de classement public des points (un succès comme « Hotte bien remplie » révèle des réservations) ;
   - la reprise d'une année précédente ne dit pas ce qui a été offert ;
   - retirer une envie réservée affiche le même message que pour une envie libre ; les réservants sont prévenus, pas l'auteur.
3. **Cloisonnement** : on ne voit que les listes des personnes avec qui on partage une famille (future notion de « cercle »).
   Exception : la « star » tirée au sort peut être d'une autre famille, et son lutin peut alors voir sa liste.
4. **Anonymat réel** dans la messagerie : le nom d'un auteur anonyme n'apparaît nulle part côté destinataire
   (carte, conversation, e-mail).
5. **Le tirage des stars est secret même pour l'admin** (qui participe) : il ne voit que l'état d'envoi/découverte.
6. **Une liste naît en brouillon**, invisible tant qu'elle n'est pas publiée, et reste modifiable après publication.
   Même les vues privées de l'admin ne montrent pas le contenu d'un brouillon (seulement ce qui y est déjà réservé).
7. **Les vues « privilégiées »** (qui offre quoi, classement) sont des droits accordés membre par membre, jamais
   implicites, et excluent toujours la propre liste du titulaire.

## 3. Historique des fonctionnalités (dans l'ordre, avec le pourquoi)

1. **Socle** : familles, listes, réservations, cadeau commun, idées secrètes, enfants gérés par leurs parents,
   éditions annuelles, « Mes achats », remplissage depuis l'URL d'un shop, rappels, connexion par lien magique.
   La connexion sans mot de passe a été choisie par David ; un « lien de connexion » à transmettre soi-même sert
   de secours quand l'e-mail n'arrive pas.
2. **Refonte visuelle** : la première version était jugée « froide, carrée, trop applicative ». Demande : sobre, clair,
   un peu (un peu !) Noël. Résultat : fond crème, cartes arrondies, titres en serif, houx, guirlande de points, flocons.
3. **Jeu des lutins** (David aime la gamification) : succès, niveaux, mot du jour, traîneau collectif, confettis,
   deux secrets cachés (3 clics sur une étoile du pied de page → neige ; taper « renard » → un renard traverse).
4. **Calendrier de l'avent** : 24 cases, mot du jour intégré, photos/messages ajoutés par l'admin, par famille.
   Les photos de famille sont déposées par les utilisateurs eux-mêmes (jamais transmises à l'assistant).
5. **Invitations par e-mail** personnalisées, plus chaleureuses et « un poil fun », avec suivi des envois et de la
   dernière visite ; liste des membres réorganisée par état (à inviter / en attente / connectés).
6. **Brouillon / publication**, annonce par e-mail à la famille à la première publication.
7. **Cartes d'envie** retravaillées deux fois (jugées longues puis incohérentes) : structure fixe, vignette toujours
   présente, statut en pastille, pied de carte aligné, cadeau commun dans une fenêtre.
8. **Tirage des stars** : chacun reçoit au hasard une personne pour qui il prévoit un plus beau cadeau ; cercle unique
   (pas d'auto-attribution ni de paire réciproque), révélation animée ; invisible pour les non-participants.
9. **Retours de la compagne** : aide pour copier le lien d'une photo (cas Amazon : images « zoomables », « Remplir »
   bloqué), pas de niveau d'envie sur une idée secrète, niveaux d'envie expliqués, listes des enfants mises en
   avant sur l'accueil, mail d'invitation expliquant la publication et le fait qu'une liste reste modifiable.
10. **Messagerie** : question sur une envie (visible de tous sous l'envie, pour éviter les doublons) ou message privé,
    anonyme par défaut, e-mails mis en forme.
11. **Vues privées de David** : « Qui offre quoi » (sur les listes et en page dédiée) et classement des points.
    Sa sœur et sa maman aiment les points : un classement familial est envisagé, mais **sans les icônes de succès**
    (elles trahiraient des réservations).

## 4. Idées évoquées, pas encore faites

- Corbeille pour récupérer une envie retirée par erreur (avec rétablissement des réservations).
- Notification « X a glissé une idée secrète sur la liste de Y ».
- Exclure les couples du tirage des stars.
- Classement familial des points (points et niveaux seulement).
- Succès collectif quand toute la famille a publié sa liste.

## 5. Leçons techniques

- Hébergement mutualisé OVH (cluster 110) : PHP 8.3 cassé après un correctif OVH le 21/10/2026 → passage en PHP 8.4.
  Une erreur fatale PHP n'arrive pas au gestionnaire d'exceptions : prévoir une journalisation dédiée.
- `mail()` d'OVH : délivrabilité fragile → service d'e-mail transactionnel recommandé pour la plateforme.
- Les nouvelles tables se créaient automatiquement au premier accès (pas de migrations) : à remplacer par de vraies
  migrations.
- Ne jamais versionner de configuration avec identifiants (`config.php`, `config2.php` de la version familiale).
- Recommandation formulée pour la plateforme : Laravel (PHP), VPS plutôt que mutualisé, e-mails en file d'attente,
  inscription + RGPD (pages légales, export et suppression des données), protection contre les abus.

## 6. Généralisation proposée (à valider)

| Version familiale | Makealist |
|---|---|
| Familles | Cercles (famille, amis, collègues…) créés par chacun |
| Édition « Noël 2026 » | Événements typés : Noël, anniversaire, mariage, naissance, crémaillère, liste permanente |
| Calendrier de l'avent, tirage des stars, thème hivernal | Modules activés pour un événement Noël, désactivables |
| Gestionnaire du site | Organisateur du cercle + super-admin de la plateforme |
| Réservations, cadeau commun, idées secrètes, messagerie, publication, jeu | Cœur commun à tous les événements |

Ordre de travail proposé : cadrage de la première version → modèle de données généralisé → ossature du dépôt
(environnement, tests, déploiement) → transfert du cœur puis des modules → exigences d'une plateforme publique →
bêta avec les deux familles en janvier, leurs retours transformés en tickets.

## 7. Façon de travailler avec David

- Toujours répondre en français.
- Après toute modification visible : ouvrir dans le navigateur, vérifier en grand écran **et en 375 px de large**,
  corriger d'office ce qui est mal aligné ou peu soigné, et montrer une capture du résultat.
- Annoncer clairement ce qui a été vérifié et ce qui ne l'a pas été.
- Lister précisément les fichiers à mettre en ligne après chaque changement.
- Ne jamais utiliser ses mots de passe ni ceux enregistrés sur sa machine ; il gère lui-même les accès (FTP, GitHub).
