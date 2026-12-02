# Types de liste

Chaque événement a un **type**. Le type est décrit une seule fois, dans `app/Domain/EventTypes.php` : libellé,
date obligatoire ou non, **qui a une liste**, fonctions proposées (quantités, cagnotte par article, invités sans
compte, tirage au sort, budget, rappels). Les contrôleurs et les vues lisent cette description au lieu de tester
`type === 'christmas'`. Ajouter un type = ajouter une entrée (et son dessin dans `partials/occasion-icon`).

Les règles de surprise restent toutes dans `app/Domain/Visibility.php` (tests : `tests/Feature/VisibilityTest.php`
et `tests/Feature/ListTypesTest.php`).

## Qui a une liste (colonne `events.mode`)

| Mode | Qui a une liste | Qui voit quoi | Types |
|---|---|---|---|
| `everyone` | chaque membre des cercles invités | règle habituelle : cercles partagés | Noël |
| `recipients` | les personnes fêtées (`event_recipients`) | règle habituelle | anniversaire, naissance, mariage, crémaillère, liste permanente, Saint-Nicolas |
| `draw` | chaque participant (`event_recipients`) | **seulement** la liste de la personne tirée au sort | Secret Santa |
| `surprise` | la personne fêtée, mais elle ne voit **pas l'événement** | les autres membres des cercles | cadeau commun |

Saint-Nicolas est un événement `recipients` dont les personnes fêtées proposées par défaut sont les enfants
(profils gérés par leurs parents) des cercles invités.

## Les types

| Type | Date | Fonctions | Particularités |
|---|---|---|---|
| Noël (`christmas`) | oui | tirage des étoiles (option), décor de Noël | inchangé |
| Saint-Nicolas (`saint_nicolas`) | 6 décembre proposé | rappel J-21 | enfants cochés par défaut |
| Anniversaire (`birthday`) | oui | rappel J-21 aux proches | |
| Naissance (`birth`) | oui | quantités, cagnotte par article | « 6 bodys », poussette financée à plusieurs |
| Mariage (`wedding`) | oui | quantités, cagnotte par article, invités sans compte | lien d'invitation public |
| Crémaillère (`housewarming`) | oui | quantités, cagnotte par article, invités sans compte | |
| Secret Santa (`secret_santa`) | oui | tirage au sort, budget plafonné | chacun ne voit que la liste de sa personne |
| Cadeau commun (`group_gift`) | facultative | cagnotte par article, suivi des versements | la personne fêtée ne voit rien |
| Liste permanente (`permanent`) | non | quantités | on y pioche pour n'importe quel événement |

## Fonctions communes

- **Quantité** (`items.quantity`) : « 6 bodys ». Chaque réservation prend un ou plusieurs exemplaires
  (`reservations.quantity`) ; l'envie reste libre tant qu'il en reste.
- **Cagnotte par article** (`items.group_only`) : celui qui gère la liste indique qu'un cadeau cher se finance à
  plusieurs ; « Je le prends » disparaît, la jauge s'affiche d'emblée.
- **Suivi des versements** (`reservations.paid_at`) : chaque participant déclare sa part versée ; l'organisateur
  du cadeau commun peut la cocher pour lui. Aucun paiement ne passe par le site.
- **Rappels** (`event_reminders`) : la tâche quotidienne envoie, une seule fois par événement, un e-mail aux
  proches J-21 (« sa liste est là ») et à la personne fêtée J-30 si sa liste est vide. Jamais un mot sur ce qui
  est réservé.
- **Piocher dans sa liste permanente** : depuis sa liste d'un événement, recopier des envies de sa liste
  permanente (copie sans les réservations).

## Tirage au sort (Secret Santa, étoiles de Noël)

Table `draws` (événement, qui offre, à qui). Un seul tirage par événement, relançable par l'organisateur tant que
personne n'a découvert sa personne. Personne ne se tire soi-même, les couples (`couples`) ne se tirent pas entre
eux. **L'organisateur ne voit que qui a découvert sa personne, jamais les paires.**

- Secret Santa : un participant ne voit que la liste de la personne qu'il a tirée (même hors de ses cercles), et
  n'y peut glisser d'idée secrète que lui. Les envies au-dessus du budget sont signalées.
- Noël avec étoiles : la règle habituelle s'applique ; en plus, chacun découvre son étoile (à qui faire un plus
  beau cadeau) et voit sa liste même si elle est d'un autre cercle.

## Invités sans compte (mariage, crémaillère)

L'organisateur active un **lien d'invitation** (`events.guest_token`, régénérable, désactivable). Avec ce lien, on
voit les listes **publiées** des personnes fêtées, sans les idées secrètes ni aucun nom de réservant. Un invité
réserve en donnant son prénom (et son e-mail s'il veut recevoir son lien) ; il reçoit un **lien personnel** pour
annuler. Avant la date, les mariés ne voient pas qui offre quoi.

**Mariage, après la date** (décision de David, 2 décembre 2026) : à partir du lendemain de la date, les mariés
voient sur leur liste « Qui vous a offert quoi » (prénom ou nom, montant, mot laissé), pour les remerciements.
Seulement pour un mariage, seulement après la date (`Visibility::giversFor`). Les membres des cercles qui
ont le droit « Qui offre quoi » voient le prénom de l'invité. Pages non indexées, envois limités.
