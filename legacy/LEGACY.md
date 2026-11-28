# Version familiale « Liste de cadeaux » (référence)

Ce dossier contient le code de la première version, privée et familiale, en ligne sur https://xmas.foxlab.be
(octobre–décembre 2026). **Il sert uniquement de référence** pour construire Makealist : il n'est ni exécuté ni
déployé depuis ce dépôt.

- PHP 8.3+ sans framework, MySQL/MariaDB, aucune dépendance. Documentation technique : `README.md`.
- Ont été volontairement exclus : `app/config.php` (identifiants de la base), la base de données de développement,
  les journaux d'e-mails et les photos du calendrier de l'avent (`storage/`).
- Les données de test évoquées dans le README (David, Sophie, Mamie, Paul, Léo, Tante Odile…) sont fictives.

## Inventaire des fonctionnalités (à transposer)

Chaque ligne indique où trouver le code. Les règles de surprise sont le cœur du produit et doivent être conservées partout.

### Cœur commun
| Fonctionnalité | Règle clé | Fichiers |
|---|---|---|
| Familles cloisonnées | Une personne peut être dans plusieurs familles ; on ne voit que les listes de ses familles | `lib/domain.php` (`can_view`, `visible_people`) |
| Listes et envies | Prix, lien, shop, photo, description, niveau d'envie (3 niveaux) | `handlers/lists.php`, `views/list.php`, `views/_item.php`, `views/item_form.php` |
| Remplissage par URL | Open Graph / JSON-LD ; protection SSRF ; Amazon bloque | `lib/preview.php` |
| Règle de la surprise | Sur sa propre liste : ni réservations ni idées secrètes chargées (côté serveur) | `lib/domain.php` (`load_items`) |
| Réservations | « Je le prends », cadeau commun avec parts, « complet », verrou contre la double réservation | `handlers/reservations.php` |
| Mes achats | Budget, « acheté », envies retirées signalées | `handlers/reservations.php`, `views/purchases.php` |
| Idées secrètes | Ajoutées par un autre, invisibles du destinataire, sans niveau d'envie | `handlers/lists.php`, `views/item_form.php` |
| Envie retirée/modifiée après réservation | Suppression douce + notification aux réservants | `lib/domain.php` (`notify_reservers`) |
| Brouillon / publication | Liste invisible tant qu'elle n'est pas publiée ; masquage temporaire sans perte des réservations | `lib/publish.php` |
| Annonce de liste | E-mail à la famille à la première publication | `lib/announce.php` |
| Enfants sans compte | Listes gérées par un ou plusieurs parents, qui voient les réservations | `lib/domain.php` (`is_guardian`, `can_manage_list`), `views/home.php` |
| Messagerie | Question sur une envie (visible de tous sous l'envie) ou message privé ; anonyme par défaut | `lib/messages.php`, `handlers/messages.php`, `views/messages.php`, `views/thread.php` |
| Reprise d'une édition | Recopier des envies d'une année précédente, sans révéler ce qui a été offert | `handlers/lists.php` (`h_import*`) |

### Compte et administration
| Fonctionnalité | Fichiers |
|---|---|
| Connexion par lien magique (pas de mot de passe), sessions 90 jours, retour à la page demandée | `lib/auth.php`, `handlers/auth.php` |
| Invitations par e-mail (HTML), suivi des envois et dernière visite | `lib/invite.php`, `views/admin_members.php` |
| Gestion : membres, familles, éditions, rappels | `handlers/admin.php`, `views/admin*.php` |
| Droits particuliers : « Qui offre quoi » (sauf sa liste), classement des points | `lib/permissions.php`, `handlers/overview.php` |
| Rappels automatiques (liste vide J-45/J-20, J-10) | `bin/cron.php` |

### Spécifique à Noël (futurs « modules »)
| Fonctionnalité | Fichiers |
|---|---|
| Calendrier de l'avent : 24 cases, mot du jour, photos/messages par famille | `lib/advent.php`, `handlers/advent.php`, `views/advent*.php` |
| Tirage des stars (cercle aléatoire, révélation animée, secret même pour l'admin) | `lib/stars.php`, `handlers/stars.php`, `views/star.php`, `views/admin_stars.php` |
| Thème visuel (guirlande, houx, flocons) | `public/assets/app.css`, `views/layout.php` |

### Jeu des lutins (gamification)
| Fonctionnalité | Fichiers |
|---|---|
| 18 succès, 6 niveaux, mot du jour, traîneau collectif, confettis | `lib/game.php`, `views/badges.php` |
| Secrets : 3 clics sur une étoile du pied de page (neige), taper « renard » | `public/assets/app.js` |
| Aucun classement public (un niveau trahirait les réservations) | — |

## Leçons de la version familiale
- Hébergement mutualisé OVH : PHP 8.3 cassé après un correctif OVH (21/10/2026) ; résolu en passant à PHP 8.4.
- `mail()` d'OVH : délivrabilité fragile → prévoir un service d'e-mail transactionnel.
- Retours des premiers tests : aide pour copier le lien d'une photo (cas Amazon), formulation des idées secrètes,
  explication des niveaux d'envie, mise en avant des listes des enfants, précision « une liste publiée reste modifiable ».
