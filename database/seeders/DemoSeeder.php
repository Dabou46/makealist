<?php

namespace Database\Seeders;

use App\Models\Circle;
use App\Models\Event;
use App\Models\GiftList;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Données fictives pour le développement local (php artisan db:seed) : un Noël qui réunit deux familles,
 * comme celui de la version familiale. Connexion : demander un lien pour david@exemple.test (affiché à l'écran en local).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $u = fn (string $name, ?string $email) => User::create(['name' => $name, 'email' => $email, 'is_managed' => $email === null]);
        $david = $u('David', 'david@exemple.test');
        $sophie = $u('Sophie', 'sophie@exemple.test');
        $mamie = $u('Mamie', 'mamie@exemple.test');
        $paul = $u('Paul', 'paul@exemple.test');
        $odile = $u('Tante Odile', 'odile@exemple.test');
        $leo = $u('Léo', null);
        $leo->guardians()->attach([$david->id, $sophie->id]);

        $d = Circle::create(['name' => 'Famille Garnier', 'kind' => 'family', 'created_by' => $david->id]);
        $c = Circle::create(['name' => 'Famille de Sophie', 'kind' => 'family', 'created_by' => $sophie->id]);
        foreach ([$david, $sophie, $leo, $mamie, $paul] as $p) {
            $d->addMember($p, $p->is($david) ? Circle::ROLE_ORGANIZER : Circle::ROLE_MEMBER);
        }
        foreach ([$sophie, $david, $leo, $odile] as $p) {
            $c->addMember($p, $p->is($sophie) ? Circle::ROLE_ORGANIZER : Circle::ROLE_MEMBER);
        }

        $noel = Event::create(['type' => 'christmas', 'name' => 'Noël '.now()->addDays(26)->year, 'event_date' => now()->addDays(26)->toDateString(), 'mode' => 'everyone', 'organizer_id' => $david->id]);
        $noel->circles()->attach([$d->id, $c->id]);
        $anniv = Event::create(['type' => 'birthday', 'name' => 'Les 40 ans de Sophie', 'event_date' => now()->addMonths(3)->toDateString(), 'mode' => 'recipients', 'organizer_id' => $david->id]);
        $anniv->circles()->attach([$c->id, $d->id]);
        $anniv->recipients()->attach($sophie->id);

        $list = fn (User $o, bool $pub = true) => tap(GiftList::create(['event_id' => $noel->id, 'owner_id' => $o->id]), fn ($l) => $pub && $l->publish());
        $item = fn (GiftList $l, string $title, array $more = []) => Item::create($more + ['gift_list_id' => $l->id, 'created_by' => $l->owner_id, 'title' => $title, 'priority' => 2]);

        $ld = $list($david);
        $item($ld, 'Casque à réduction de bruit', ['price' => 249, 'shop' => 'Fnac', 'priority' => 1, 'description' => 'Modèle sans fil, plutôt noir.', 'url' => 'https://www.fnac.com/']);
        $livre = $item($ld, 'Le dernier tome de la BD Blake et Mortimer', ['price' => 16.95, 'shop' => 'Librairie du coin']);
        $item($ld, 'Chaussettes rigolotes', ['price' => 12, 'priority' => 3]);
        Reservation::create(['item_id' => $livre->id, 'user_id' => $mamie->id, 'kind' => 'full']);
        Item::create(['gift_list_id' => $ld->id, 'created_by' => $sophie->id, 'title' => 'Montre de plongée', 'is_secret' => true, 'price' => 180]);

        $ls = $list($sophie);
        $velo = $item($ls, 'Vélo électrique', ['price' => 1200, 'priority' => 1, 'shop' => 'Décathlon', 'description' => "Cadre bas, taille M. On peut se mettre à plusieurs !"]);
        Reservation::create(['item_id' => $velo->id, 'user_id' => $david->id, 'kind' => 'part', 'amount' => 400, 'note' => "Je m'occupe de la commande"]);
        Reservation::create(['item_id' => $velo->id, 'user_id' => $odile->id, 'kind' => 'part', 'amount' => 150]);
        $item($ls, 'Coffret de thés', ['price' => 35, 'shop' => 'Palais des Thés']);

        $ll = $list($leo);
        $lego = $item($ll, 'Lego Technic, la grue', ['price' => 89.99, 'priority' => 1]);
        Reservation::create(['item_id' => $lego->id, 'user_id' => $odile->id, 'kind' => 'full']);
        $item($ll, 'Livre sur les dinosaures', ['price' => 14.5]);

        $lm = $list($mamie, false);
        $item($lm, 'Plaid tout doux');
        $list($paul, true);
        $item(GiftList::where('owner_id', $paul->id)->first(), 'Places de concert', ['price' => 70, 'priority' => 1]);
    }
}
