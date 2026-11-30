<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\Event;
use App\Models\GiftList;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Le décor de Noël (guirlande, logo au houx, couleurs sapin) n'apparaît que dans un événement de type Noël.
 * Partout ailleurs (accueil, cercles, anniversaire…), le site reste neutre.
 */
class ThemeTest extends TestCase
{
    use RefreshDatabase;

    private User $david;
    private Event $noel, $anniv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->david = User::factory()->create(['name' => 'David']);
        $sophie = User::factory()->create(['name' => 'Sophie']);
        $circle = Circle::create(['name' => 'Famille', 'kind' => 'family', 'created_by' => $this->david->id]);
        $circle->addMember($this->david, Circle::ROLE_ORGANIZER);
        $circle->addMember($sophie, Circle::ROLE_MEMBER);

        $this->noel = Event::create(['type' => 'christmas', 'name' => 'Noël 2027', 'event_date' => '2027-12-25',
            'mode' => Event::MODE_EVERYONE, 'organizer_id' => $this->david->id]);
        $this->noel->circles()->attach($circle->id);
        $this->anniv = Event::create(['type' => 'birthday', 'name' => 'Les 40 ans de Sophie', 'event_date' => '2027-03-02',
            'mode' => Event::MODE_RECIPIENTS, 'organizer_id' => $this->david->id]);
        $this->anniv->circles()->attach($circle->id);
        $this->anniv->recipients()->attach($sophie->id);
        GiftList::create(['event_id' => $this->noel->id, 'owner_id' => $this->david->id]);
        // David a réservé une envie de Sophie pour Noël : « Mes achats » parle donc d'un Noël, sans en prendre le décor.
        $list = GiftList::create(['event_id' => $this->noel->id, 'owner_id' => $sophie->id]);
        $list->publish();
        $item = Item::create(['gift_list_id' => $list->id, 'created_by' => $sophie->id, 'title' => 'Coffret de thés', 'priority' => 2]);
        Reservation::create(['item_id' => $item->id, 'user_id' => $this->david->id, 'kind' => 'full']);
    }

    public function test_the_public_home_page_has_no_christmas_decor(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('assets/logo/makealist.svg', false)
            ->assertDontSee('theme-noel', false)
            ->assertDontSee('class="lights"', false);
    }

    public function test_pages_outside_a_christmas_event_stay_neutral(): void
    {
        $this->actingAs($this->david);
        foreach (['/', '/cercles', '/mes-achats', '/evenements/'.$this->anniv->id] as $url) {
            $this->get($url)->assertOk()->assertDontSee('theme-noel', false)->assertDontSee('makealist-noel.svg', false);
        }
    }

    public function test_a_christmas_event_and_its_lists_get_the_christmas_decor(): void
    {
        $this->actingAs($this->david);
        foreach (['/evenements/'.$this->noel->id, '/evenements/'.$this->noel->id.'/listes/'.$this->david->id] as $url) {
            $this->get($url)->assertOk()->assertSee('theme-noel', false)->assertSee('makealist-noel.svg', false)->assertSee('class="lights"', false);
        }
    }

    public function test_the_winter_theme_module_can_turn_the_decor_off(): void
    {
        DB::table('event_modules')->insert(['event_id' => $this->noel->id, 'module' => 'winter_theme', 'enabled' => false,
            'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->david)->get('/evenements/'.$this->noel->id)->assertOk()->assertDontSee('theme-noel', false);
    }

    public function test_a_new_event_no_longer_defaults_to_christmas(): void
    {
        $this->actingAs($this->david)->get('/evenements/nouveau')->assertOk()
            ->assertSee("Choisis l'occasion", false)->assertDontSee('theme-noel', false);
    }
}
