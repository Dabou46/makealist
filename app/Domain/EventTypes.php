<?php

namespace App\Domain;

use App\Models\Event;

/**
 * Le registre des types d'événement (docs/TYPES-DE-LISTE.md) : un seul endroit pour dire, par type,
 * s'il faut une date, qui a une liste et quelles fonctions sont proposées.
 *
 * Fonctions (features) :
 *   quantities   plusieurs exemplaires d'une envie (« 6 bodys »)
 *   group_only   cagnotte par article : un cadeau cher se finance à plusieurs
 *   payments     suivi des versements de chaque participant
 *   guests       lien d'invitation pour des invités sans compte
 *   draw         tirage au sort (Secret Santa)
 *   stars        tirage des étoiles, en option (Noël)
 *   budget       budget plafonné par cadeau
 *   children     les enfants des cercles sont cochés d'office comme personnes fêtées
 */
class EventTypes
{
    public const ALL = [
        'christmas' => [
            'label' => 'Noël', 'mode' => Event::MODE_EVERYONE, 'date' => 'required',
            'features' => ['stars'], 'reminder_days' => null,
            'tagline' => 'Chacun fait sa liste et tout le monde offre à tout le monde. Le seul moment où le site sort les guirlandes.',
            'name_hint' => 'Noël 2027',
        ],
        'saint_nicolas' => [
            'label' => 'Saint-Nicolas', 'mode' => Event::MODE_RECIPIENTS, 'date' => 'required',
            'features' => ['children'], 'reminder_days' => 21, 'default_date' => '12-06',
            'tagline' => 'Les listes des enfants, remplies par leurs parents, pour le grand saint du 6 décembre.',
            'name_hint' => 'Saint-Nicolas 2027',
        ],
        'birthday' => [
            'label' => 'Anniversaire', 'mode' => Event::MODE_RECIPIENTS, 'date' => 'required',
            'features' => [], 'reminder_days' => 21,
            'tagline' => 'La liste de la personne fêtée, et un rappel à ses proches trois semaines avant.',
            'name_hint' => 'Les 40 ans de Sophie',
        ],
        'birth' => [
            'label' => 'Naissance', 'mode' => Event::MODE_RECIPIENTS, 'date' => 'required',
            'features' => ['quantities', 'group_only'], 'reminder_days' => null,
            'tagline' => 'Baby shower ou naissance : plusieurs exemplaires d’un même article, et les gros achats financés à plusieurs.',
            'name_hint' => 'La naissance de Léa',
        ],
        'wedding' => [
            'label' => 'Mariage', 'mode' => Event::MODE_RECIPIENTS, 'date' => 'required',
            'features' => ['quantities', 'group_only', 'guests'], 'reminder_days' => null,
            'tagline' => 'Une liste ouverte aussi aux invités sans compte, qui réservent sans que les mariés sachent qui offre quoi.',
            'name_hint' => 'Le mariage de Julie et Tom',
        ],
        'housewarming' => [
            'label' => 'Crémaillère', 'mode' => Event::MODE_RECIPIENTS, 'date' => 'required',
            'features' => ['quantities', 'group_only', 'guests'], 'reminder_days' => null,
            'tagline' => 'De quoi équiper la nouvelle maison, avec un lien à donner aux invités, même sans compte.',
            'name_hint' => 'La crémaillère de Marc',
        ],
        'secret_santa' => [
            'label' => 'Secret Santa', 'mode' => Event::MODE_DRAW, 'date' => 'required',
            'features' => ['draw', 'budget'], 'reminder_days' => null,
            'tagline' => 'Chacun tire au sort une personne et ne voit que sa liste, avec un budget fixé à l’avance. Pour Noël, les collègues ou les amis.',
            'name_hint' => 'Secret Santa du bureau',
        ],
        'group_gift' => [
            'label' => 'Cadeau commun', 'mode' => Event::MODE_SURPRISE, 'date' => 'optional',
            'features' => ['group_only', 'payments'], 'reminder_days' => null,
            'tagline' => 'Un beau cadeau financé à plusieurs, avec qui a versé quoi. La personne fêtée n’en voit rien.',
            'name_hint' => 'Les 60 ans de Papa',
        ],
        'permanent' => [
            'label' => 'Liste permanente', 'mode' => Event::MODE_RECIPIENTS, 'date' => 'none',
            'features' => ['quantities'], 'reminder_days' => null,
            'tagline' => 'Sans date : une liste toujours à jour, où piocher pour n’importe quelle occasion.',
            'name_hint' => 'Mes envies',
        ],
    ];

    /** @return array<string, string> type => libellé */
    public static function labels(): array
    {
        return array_map(fn ($t) => $t['label'], self::ALL);
    }

    public static function exists(?string $type): bool
    {
        return $type !== null && isset(self::ALL[$type]);
    }

    public static function get(string $type): array
    {
        return self::ALL[$type] ?? self::ALL['birthday'];
    }

    public static function label(string $type): string
    {
        return self::ALL[$type]['label'] ?? $type;
    }

    public static function mode(string $type): string
    {
        return self::get($type)['mode'];
    }

    public static function has(string $type, string $feature): bool
    {
        return in_array($feature, self::get($type)['features'], true);
    }

    /** 'required', 'optional' ou 'none'. */
    public static function dateRule(string $type): string
    {
        return self::get($type)['date'];
    }

    public static function reminderDays(string $type): ?int
    {
        return self::get($type)['reminder_days'];
    }

    /** Pour le formulaire : la description du type lue par le petit script (date, personnes fêtées…). */
    public static function forForm(): array
    {
        return array_map(fn ($t) => [
            'mode' => $t['mode'],
            'date' => $t['date'],
            'children' => in_array('children', $t['features'], true),
            'budget' => in_array('budget', $t['features'], true),
            'stars' => in_array('stars', $t['features'], true),
            'hint' => $t['name_hint'],
            'tagline' => $t['tagline'],
        ], self::ALL);
    }
}
