<?php
declare(strict_types=1);

// Calendrier de l'avent : 24 cases, du 1er au 24 décembre de l'année de l'édition.
// Chaque case contient un petit mot fourni ici, plus les photos et messages ajoutés depuis Gestion.

/** Ordre d'affichage des cases, mélangé comme sur un vrai calendrier. */
const ADVENT_ORDER = [7, 18, 2, 23, 11, 5, 14, 20, 1, 9, 16, 24, 4, 12, 21, 6, 19, 3, 15, 10, 22, 8, 17, 13];

const ADVENT_PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

/** Requête sur une table arrivée après l'installation : crée les tables manquantes puis réessaie. */
function q_auto(string $sql, array $params = []): PDOStatement
{
    try {
        return q($sql, $params);
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S02') {
            throw $e;
        }
        run_schema();
        return q($sql, $params);
    }
}

/** Date du jour ; en mode debug, 'fake_today' dans la configuration permet de tester décembre. */
function advent_today(): string
{
    $fake = config('debug') ? (string) config('fake_today', '') : '';
    return $fake !== '' ? $fake : date('Y-m-d');
}

/** L'édition a-t-elle un calendrier ? (événement en décembre) */
function advent_exists(?array $event): bool
{
    return $event !== null && date('n', strtotime($event['event_date'])) === '12';
}

function advent_door_date(array $event, int $day): string
{
    return sprintf('%s-12-%02d', date('Y', strtotime($event['event_date'])), $day);
}

/** La case peut-elle être ouverte aujourd'hui ? Jamais avant sa date. */
function advent_unlocked(array $event, int $day): bool
{
    return $day >= 1 && $day <= 24 && advent_today() >= advent_door_date($event, $day);
}

/** Le calendrier a commencé (on est au moins le 1er décembre). */
function advent_started(array $event): bool
{
    return advent_exists($event) && advent_unlocked($event, 1);
}

/** Numéro de la case du jour, ou 0 hors du 1er–24 décembre. */
function advent_current_day(array $event): int
{
    for ($day = 24; $day >= 1; $day--) {
        if (advent_today() === advent_door_date($event, $day)) {
            return $day;
        }
    }
    return 0;
}

function advent_opened(array $me, array $event): array
{
    return array_map('intval', q_auto(
        'SELECT day FROM advent_opens WHERE user_id = ? AND event_id = ? ORDER BY day',
        [$me['id'], $event['id']]
    )->fetchAll(PDO::FETCH_COLUMN));
}

/** Photos et messages d'une case visibles par $me : ceux pour tout le monde et ceux de ses familles. */
function advent_entries(array $me, array $event, int $day): array
{
    return q_auto(
        'SELECT a.*, f.name AS family_name, u.name AS author FROM advent_entries a
         LEFT JOIN families f ON f.id = a.family_id
         JOIN users u ON u.id = a.created_by
         WHERE a.event_id = ? AND a.day = ?
           AND (a.family_id IS NULL OR a.family_id IN (SELECT family_id FROM family_user WHERE user_id = ?))
         ORDER BY a.id',
        [$event['id'], $day, $me['id']]
    )->fetchAll();
}

function advent_photo_path(string $file): string
{
    return ROOT_DIR . '/storage/advent/' . basename($file);
}

/** Le petit mot de chaque case : [rubrique, texte, réponse éventuelle]. */
function advent_words(): array
{
    return [
        1  => ['Bienvenue', "Et voilà, c'est parti pour 24 jours ! Une case par jour, pas de triche : les lutins surveillent."],
        2  => ['Blague', "Que dit un sapin de Noël qui arrive en retard ? « Je vais encore me faire enguirlander. »"],
        3  => ['Défi du jour', "Vérifie que ta liste est à jour : une envie en trop, une taille à préciser, un lien cassé ?"],
        4  => ['Devinette', "Je passe par la cheminée, je suis tout noir en ressortant, et pourtant on est content de me voir. Qui suis-je ?", 'Le ramoneur. (Le Père Noël, lui, reste propre : c\'est magique.)'],
        5  => ['Le savais-tu ?', "Le renne au nez rouge, Rudolph, n'est pas une vieille légende : il a été inventé en 1939 pour le livret de Noël d'un grand magasin américain."],
        6  => ['Saint-Nicolas', "Bonne fête de Saint-Nicolas ! Tu as été sage ? Ne réponds pas trop vite. Défi : offre un chocolat ou une mandarine à quelqu'un aujourd'hui."],
        7  => ['Blague', "Pourquoi le Père Noël rit-il tout le temps ? Parce qu'il a une hotte de bonne humeur."],
        8  => ['Défi du jour', "Écris à quelqu'un de la famille à qui tu n'as plus parlé depuis un moment. Juste pour dire bonjour."],
        9  => ['Devinette', "Qu'est-ce qui tombe en hiver sans jamais se faire mal ?", 'La neige.'],
        10 => ['Astuce de lutin', "Une idée de cadeau pour quelqu'un ? Glisse-la en « idée secrète » sur sa liste : toute la famille la verra, sauf lui."],
        11 => ['Blague', "Comment appelle-t-on un chat tombé dans un pot de peinture le 25 décembre ? Un chat-peint de Noël."],
        12 => ['Mi-parcours', "La moitié du calendrier est ouverte ! Défi : mets un chant de Noël et chante le refrain à voix haute. Oui, maintenant."],
        13 => ['Le savais-tu ?', "« Jingle Bells » est la première chanson jouée dans l'espace : en décembre 1965, deux astronautes de Gemini 6 l'ont interprétée à l'harmonica et aux grelots."],
        14 => ['Défi du jour', "Fais un tour dans « Mes achats » et coche ce qui est déjà acheté. Le lutin comptable te remercie."],
        15 => ['Devinette', "J'ai des aiguilles mais je ne couds pas, et en décembre je porte des bijoux. Qui suis-je ?", 'Le sapin.'],
        16 => ['Blague', "Quel est le comble pour un lutin ? Ne pas être à la hauteur."],
        17 => ['Défi du jour', "Prépare un chocolat chaud. Avec de la chantilly. C'est un ordre du pôle Nord."],
        18 => ['Le savais-tu ?', "Le calendrier de l'avent imprimé est né en Allemagne au début du XXe siècle. Les cases au chocolat, elles, ne sont arrivées que plus tard."],
        19 => ['Astuce de lutin', "Il reste des envies libres sur les listes ? C'est le moment : les meilleures idées partent toujours en dernier… ou jamais."],
        20 => ['Devinette', "Je grandis quand on me nourrit de bois et je meurs quand on me donne à boire. Qui suis-je ?", 'Le feu de cheminée.'],
        21 => ["C'est l'hiver", "Aujourd'hui ou presque, c'est la nuit la plus longue de l'année. Dès demain les jours rallongent : allume une bougie pour fêter ça."],
        22 => ['Défi du jour', "Dernière ligne droite : il te manque un cadeau ? Du papier ? Du ruban adhésif ? On en manque toujours."],
        23 => ['Blague', "Que prend un renne quand il a mal à la gorge ? Rien : il laisse le Père Noël conduire."],
        24 => ['Réveillon', "Dernière case ! Les listes ont fait leur travail, place à la fête. Joyeux Noël à toute la famille."],
    ];
}
