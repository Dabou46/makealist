<?php
declare(strict_types=1);

// Le jeu des lutins : succès personnels, niveau, mot du jour.
// Règle d'or : rien ici ne doit trahir une surprise. Les succès ne sont visibles que par leur propriétaire,
// et aucun classement ne montre l'activité des autres.

const GAME_LEVELS = [
    0   => 'Lutin stagiaire',
    30  => 'Lutin emballeur',
    80  => 'Lutin confirmé',
    140 => "Chef d'atelier",
    200 => 'Bras droit du Père Noël',
    260 => 'Légende du pôle Nord',
];

const GAME_SECRETS = ['flocon', 'renard'];

/** code => [icône, nom, comment l'obtenir, points] */
function game_badges(): array
{
    return [
        'premiere_envie'    => ['✏️', 'Première envie', 'Ajouter une première envie à ta liste.', 10],
        'liste_publiee'     => ['📣', "C'est officiel", 'Publier ta liste pour que la famille la découvre.', 15],
        'liste_garnie'      => ['📜', 'Liste bien garnie', 'Avoir 5 envies sur ta liste.', 20],
        'lettre_pere_noel'  => ['💌', 'Lettre au Père Noël', 'Avoir 10 envies sur ta liste. Quel appétit !', 30],
        'sens_du_detail'    => ['🔎', 'Sens du détail', 'Au moins 3 envies, toutes avec un prix et un lien ou un magasin.', 20],
        'leve_tot'          => ['🐓', 'Lève-tôt', 'Commencer ta liste plus de 30 jours avant le jour J.', 20],
        'premier_cadeau'    => ['🎁', 'Premier cadeau', 'Réserver un premier cadeau.', 10],
        'hotte'             => ['🛷', 'Hotte bien remplie', 'Réserver 5 cadeaux.', 30],
        'personne_oubliee'  => ['🤝', "Personne n'est oublié", 'Avoir réservé un cadeau pour chaque personne de tes familles.', 40],
        'esprit_equipe'     => ['🧩', "Esprit d'équipe", 'Participer à un cadeau commun.', 20],
        'lutin_malin'       => ['🤫', 'Lutin malin', "Glisser une idée secrète sur la liste de quelqu'un.", 15],
        'mission_accomplie' => ['✅', 'Mission accomplie', 'Tous tes cadeaux réservés sont marqués « achetés ».', 30],
        'parent_lutin'      => ['🧸', 'Lutin de confiance', 'Remplir la liste de chaque enfant dont tu as la charge.', 20],
        'premier_chocolat'  => ['🍫', 'Premier chocolat', "Ouvrir une première case du calendrier de l'avent.", 10],
        'gourmand'          => ['🍪', 'Gourmand', 'Ouvrir 12 cases du calendrier.', 20],
        'calendrier_complet' => ['🌟', 'Calendrier complet', 'Ouvrir les 24 cases du calendrier.', 40],
        'flocon'            => ['❄️', 'Il neige !', 'Tu as fait tomber la neige.', 10],
        'renard'            => ['🦊', 'Renard des neiges', 'Tu as appelé le renard.', 15],
    ];
}

/** Succès actuellement mérités, calculés depuis les données (hors secrets). */
function game_earned(array $me, array $event): array
{
    $args = [$me['id'], $event['id']];
    $own = q(
        "SELECT COUNT(*) AS n, MIN(created_at) AS first_at,
                COALESCE(SUM(price IS NOT NULL AND (COALESCE(url, '') <> '' OR COALESCE(shop, '') <> '')), 0) AS detailed
         FROM items WHERE owner_id = ? AND event_id = ? AND deleted_at IS NULL AND is_secret = 0",
        $args
    )->fetch();
    $res = q(
        "SELECT COUNT(*) AS n, COUNT(DISTINCT i.owner_id) AS people,
                COALESCE(SUM(r.kind = 'part'), 0) AS parts, COALESCE(SUM(r.purchased), 0) AS bought
         FROM reservations r JOIN items i ON i.id = r.item_id
         WHERE r.user_id = ? AND i.event_id = ? AND i.deleted_at IS NULL",
        $args
    )->fetch();
    $secrets = (int) q('SELECT COUNT(*) FROM items WHERE created_by = ? AND event_id = ? AND is_secret = 1 AND deleted_at IS NULL', $args)->fetchColumn();
    $kids = q(
        'SELECT COUNT(*) AS total,
                COALESCE(SUM(EXISTS (SELECT 1 FROM items i WHERE i.owner_id = g.child_id AND i.event_id = ? AND i.deleted_at IS NULL AND i.is_secret = 0)), 0) AS filled
         FROM guardians g WHERE g.guardian_id = ?',
        [$event['id'], $me['id']]
    )->fetch();

    $n = (int) $own['n'];
    $r = (int) $res['n'];
    $others = count(visible_people($me)) - 1;
    $doors = count(advent_opened($me, $event));
    $early = $own['first_at'] && strtotime($own['first_at']) <= strtotime($event['event_date']) - 30 * 86400;

    return array_keys(array_filter([
        'premiere_envie'    => $n >= 1,
        'liste_publiee'     => $n >= 1 && list_published($me['id'], $event['id']),
        'liste_garnie'      => $n >= 5,
        'lettre_pere_noel'  => $n >= 10,
        'sens_du_detail'    => $n >= 3 && (int) $own['detailed'] === $n,
        'leve_tot'          => $early,
        'premier_cadeau'    => $r >= 1,
        'hotte'             => $r >= 5,
        'personne_oubliee'  => $others >= 2 && (int) $res['people'] >= $others,
        'esprit_equipe'     => (int) $res['parts'] >= 1,
        'lutin_malin'       => $secrets >= 1,
        'mission_accomplie' => $r >= 1 && (int) $res['bought'] === $r,
        'parent_lutin'      => (int) $kids['total'] >= 1 && (int) $kids['filled'] === (int) $kids['total'],
        'premier_chocolat'  => $doors >= 1,
        'gourmand'          => $doors >= 12,
        'calendrier_complet' => $doors >= 24,
    ]));
}

function game_unlocked(array $me, array $event): array
{
    try {
        return q('SELECT code FROM achievements WHERE user_id = ? AND event_id = ?', [$me['id'], $event['id']])->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S02') {
            throw $e;
        }
        run_schema(); // site installé avant l'arrivée du jeu : on crée la table manquante
        return [];
    }
}

function game_unlock(array $me, array $event, string $code): bool
{
    return q(
        'INSERT IGNORE INTO achievements (user_id, event_id, code, unlocked_at) VALUES (?, ?, ?, ?)',
        [$me['id'], $event['id'], $code, now()]
    )->rowCount() > 0;
}

/** Débloque ce qui vient d'être mérité ; renvoie les nouveaux succès à fêter. Un succès acquis le reste. */
function game_sync(array $me, array $event): array
{
    if ($event['archived']) {
        return [];
    }
    $have = game_unlocked($me, $event);
    $badges = game_badges();
    $new = [];
    foreach (array_diff(game_earned($me, $event), $have) as $code) {
        if (game_unlock($me, $event, $code)) {
            $new[] = $badges[$code];
        }
    }
    return $new;
}

/** État du joueur pour l'affichage : points, niveau, progression vers le suivant. */
function game_state(array $me, array $event): array
{
    $badges = game_badges();
    $have = array_values(array_intersect(array_keys($badges), game_unlocked($me, $event)));
    $points = 0;
    foreach ($have as $code) {
        $points += $badges[$code][3];
    }
    $level = 0;
    $floor = 0;
    $next = null;
    foreach (array_keys(GAME_LEVELS) as $i => $threshold) {
        if ($points >= $threshold) {
            $level = $i;
            $floor = $threshold;
        } elseif ($next === null) {
            $next = $threshold;
        }
    }
    return [
        'have'    => $have,
        'points'  => $points,
        'level'   => $level + 1,
        'title'   => GAME_LEVELS[$floor],
        'next'    => $next,
        'nextTitle' => $next !== null ? GAME_LEVELS[$next] : null,
        'percent' => $next !== null ? (int) round(($points - $floor) / ($next - $floor) * 100) : 100,
    ];
}

/** Petit mot du jour, le même pour toute la famille. */
function game_daily_word(): string
{
    $words = [
        "Astuce : colle le lien du shop dans une envie, puis « Remplir » — le lutin recopie le nom, le prix et la photo.",
        "Un lutin averti précise toujours la taille et la couleur.",
        "Que dit un sapin de Noël qui arrive en retard ? « Je vais encore me faire enguirlander. »",
        "Une liste détaillée, c'est un Père Noël qui ne se trompe pas de modèle.",
        "Astuce : une idée de cadeau pour quelqu'un ? Glisse-la en « idée secrète » sur sa liste, il n'en saura rien.",
        "Pourquoi le Père Noël rit-il tout le temps ? Parce qu'il a une hotte de bonne humeur.",
        "Les petits prix font aussi les grandes joies : pense à en glisser quelques-uns dans ta liste.",
        "Astuce : trop cher pour un seul lutin ? Propose un cadeau commun.",
        "Comment appelle-t-on un chat tombé dans un pot de peinture le 25 décembre ? Un chat-peint de Noël.",
        "Le lutin comptable recommande : « Mes achats » additionne tout pour toi.",
        "Un cadeau acheté, une case cochée : « Marquer acheté » évite les sueurs froides du 24.",
        "Quel est le comble pour un lutin ? Ne pas être à la hauteur.",
        "Il paraît qu'il y a quelques secrets cachés sur ce site. Le lutin n'a rien dit.",
        "Astuce : « J'adorerais » en haut de liste, « Pourquoi pas » en bas — tes proches sauront où viser.",
        "Que prend un renne quand il a mal à la gorge ? Du sirop d'érable… enfin, il essaie.",
        "Une liste remplie tôt, c'est une famille détendue en décembre.",
    ];
    return $words[(int) date('z') % count($words)];
}

function game_cheer(): string
{
    $cheers = [
        "C'est noté, ce cadeau est pour toi !",
        'Ho ho ho, bien joué !',
        'Un cadeau de moins à chercher !',
        'Le lutin en chef approuve ce choix.',
        'Excellent choix, ça va faire plaisir.',
    ];
    return $cheers[array_rand($cheers)];
}
