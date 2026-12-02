<?php

namespace Tests\Feature;

use App\Domain\Draws;
use App\Domain\Refused;
use App\Domain\Reminders;
use App\Domain\Reservations;
use App\Mail\EventReminderMail;
use App\Mail\GuestReservationMail;
use App\Models\Circle;
use App\Models\Draw;
use App\Models\Event;
use App\Models\GiftList;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Les types de liste (docs/TYPES-DE-LISTE.md), par les pages et le domaine. Les règles de surprise propres
 * à chaque type sont dans VisibilityTest.
 *
 *   Famille : David, Sophie, Léo (enfant de David et Sophie), Mamie, Odile
 */
class ListTypesTest extends TestCase
{
    use RefreshDatabase;

    private User $david, $sophie, $leo, $mamie, $odile;
    private Circle $famille;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->david = User::factory()->create(['name' => 'David']);
        $this->sophie = User::factory()->create(['name' => 'Sophie']);
        $this->mamie = User::factory()->create(['name' => 'Mamie']);
        $this->odile = User::factory()->create(['name' => 'Odile']);
        $this->leo = User::factory()->managed()->create(['name' => 'Léo']);
        $this->leo->guardians()->attach([$this->david->id, $this->sophie->id]);
        $this->famille = Circle::create(['name' => 'Famille', 'kind' => 'family', 'created_by' => $this->david->id]);
        foreach ([$this->david, $this->sophie, $this->leo, $this->mamie, $this->odile] as $i => $u) {
            $this->famille->addMember($u, $i === 0 ? Circle::ROLE_ORGANIZER : Circle::ROLE_MEMBER);
        }
    }

    // --- Création -----------------------------------------------------------------------------------------

    public function test_each_type_gets_its_mode_from_the_registry(): void
    {
        $this->actingAs($this->david);
        $cases = [
            'christmas' => [[], Event::MODE_EVERYONE],
            'saint_nicolas' => [[$this->leo->id], Event::MODE_RECIPIENTS],
            'birth' => [[$this->sophie->id], Event::MODE_RECIPIENTS],
            'secret_santa' => [[$this->david->id, $this->sophie->id, $this->mamie->id], Event::MODE_DRAW],
            'group_gift' => [[$this->mamie->id], Event::MODE_SURPRISE],
        ];
        foreach ($cases as $type => [$recipients, $mode]) {
            $this->post(route('events.store'), ['type' => $type, 'name' => $type, 'event_date' => '2027-06-01',
                'circles' => [$this->famille->id], 'recipients' => $recipients, 'budget' => '20'])->assertSessionHasNoErrors();
            $event = Event::where('name', $type)->firstOrFail();
            $this->assertSame($mode, $event->mode, $type);
            $this->assertSame($type === 'secret_santa' ? '20.00' : null, $event->budget, $type);
        }
    }

    public function test_saint_nicolas_proposes_the_next_6_december(): void
    {
        $this->travelTo('2027-12-10');
        $this->actingAs($this->david)->get(route('events.create', ['type' => 'saint_nicolas']))
            ->assertOk()->assertSee('value="2028-12-06"', false);
    }

    public function test_a_group_gift_cannot_be_for_yourself_and_a_draw_needs_three_people(): void
    {
        $this->actingAs($this->david);
        $this->post(route('events.store'), ['type' => 'group_gift', 'name' => 'Pour moi', 'circles' => [$this->famille->id],
            'recipients' => [$this->david->id]])->assertSessionHasErrors('recipients');
        $this->post(route('events.store'), ['type' => 'secret_santa', 'name' => 'Trop petit', 'event_date' => '2027-12-20',
            'circles' => [$this->famille->id], 'recipients' => [$this->david->id, $this->sophie->id]])->assertSessionHasErrors('recipients');
        $this->assertSame(0, Event::count());
    }

    // --- Quantités et cagnotte par article -----------------------------------------------------------------

    public function test_an_item_with_several_copies_stays_free_until_all_are_reserved(): void
    {
        [$list] = $this->birthList();
        $bodys = $this->item($list, 'Bodys', ['quantity' => 6]);

        $this->actingAs($this->mamie)->post(route('items.reserve', $bodys), ['kind' => 'full', 'quantity' => 2])->assertSessionHas('party');
        $this->actingAs($this->odile)->post(route('items.reserve', $bodys), ['kind' => 'full', 'quantity' => 5])->assertSessionHas('err');
        $this->actingAs($this->odile)->post(route('items.reserve', $bodys), ['kind' => 'full', 'quantity' => 4])->assertSessionHas('party');
        $this->actingAs($this->david)->post(route('items.reserve', $bodys), ['kind' => 'full', 'quantity' => 1])->assertSessionHas('err');

        $this->assertSame(6, (int) Reservation::where('item_id', $bodys->id)->sum('quantity'));
        // Sophie, la maman, ne voit rien sur sa liste.
        $this->actingAs($this->sophie)->get(route('lists.show', [$list->event_id, $this->sophie]))
            ->assertOk()->assertDontSee('Encore')->assertDontSee('Réservé');
    }

    public function test_a_group_only_item_only_accepts_contributions(): void
    {
        [$list] = $this->birthList();
        $poussette = $this->item($list, 'Poussette', ['price' => 600, 'group_only' => true]);

        $this->actingAs($this->mamie)->get(route('lists.show', [$list->event_id, $this->sophie]))
            ->assertSee('Cagnotte')->assertDontSee('Je le prends');
        $this->actingAs($this->mamie)->post(route('items.reserve', $poussette), ['kind' => 'full'])->assertSessionHas('party');
        $this->assertSame(Reservation::PART, Reservation::firstOrFail()->kind);
        $this->actingAs($this->odile)->post(route('items.reserve', $poussette), ['kind' => 'part', 'amount' => '50'])->assertSessionHas('party');
        $this->assertSame(2, Reservation::where('item_id', $poussette->id)->count());
    }

    // --- Cadeau commun : suivi des versements -------------------------------------------------------------

    public function test_contributions_to_a_group_gift_are_marked_paid_by_their_author_or_the_organizer(): void
    {
        $gift = $this->event('group_gift', Event::MODE_SURPRISE, [$this->mamie]);
        $list = GiftList::create(['event_id' => $gift->id, 'owner_id' => $this->mamie->id]);
        $this->actingAs($this->sophie)->post(route('items.store', $list), ['title' => 'Liseuse', 'price' => '150', 'group_only' => '1'])->assertRedirect();
        $item = Item::firstOrFail();
        $this->assertTrue($item->is_secret);
        $this->post(route('items.reserve', $item), ['kind' => 'part', 'amount' => '50']);
        $this->actingAs($this->odile)->post(route('items.reserve', $item), ['kind' => 'part', 'amount' => '30']);
        [$sophiePart, $odilePart] = Reservation::orderBy('id')->get()->all();

        $this->actingAs($this->sophie)->post(route('reservations.paid', $sophiePart))->assertRedirect();
        $this->actingAs($this->sophie)->post(route('reservations.paid', $odilePart))->assertNotFound();
        $this->actingAs($this->david)->post(route('reservations.paid', $odilePart))->assertRedirect(); // l'organisateur collecte
        $this->assertNotNull($sophiePart->fresh()->paid_at);
        $this->assertNotNull($odilePart->fresh()->paid_at);

        $this->actingAs($this->odile)->get(route('lists.show', [$gift, $this->mamie]))->assertOk()
            ->assertSee('Le cadeau pour Mamie')->assertSee(eur(80))->assertSee('déjà versés');
        $this->actingAs($this->mamie)->get(route('lists.show', [$gift, $this->mamie]))->assertForbidden();
    }

    // --- Tirage au sort -----------------------------------------------------------------------------------

    public function test_a_draw_is_one_cycle_without_self_or_couples(): void
    {
        $people = [$this->david, $this->sophie, $this->mamie, $this->odile];
        DB::table('couples')->insert(['user_a_id' => $this->david->id, 'user_b_id' => $this->sophie->id]);
        $santa = $this->event('secret_santa', Event::MODE_DRAW, $people);

        for ($i = 0; $i < 20; $i++) {
            app(Draws::class)->draw($santa);
            $pairs = Draw::where('event_id', $santa->id)->pluck('receiver_id', 'giver_id');
            $this->assertCount(4, $pairs);
            $this->assertEqualsCanonicalizing(collect($people)->pluck('id')->all(), $pairs->values()->all());
            foreach ($pairs as $giver => $receiver) {
                $this->assertNotSame($giver, $receiver);
                $this->assertFalse(in_array([$giver, $receiver], [[$this->david->id, $this->sophie->id], [$this->sophie->id, $this->david->id]], true));
            }
        }
    }

    public function test_publishing_in_a_secret_santa_only_tells_the_person_who_drew_you(): void
    {
        $santa = $this->event('secret_santa', Event::MODE_DRAW, [$this->david, $this->sophie, $this->mamie, $this->odile]);
        app(Draws::class)->draw($santa);
        $list = GiftList::create(['event_id' => $santa->id, 'owner_id' => $this->mamie->id]);
        $this->item($list, 'Écharpe');
        $giver = User::find(Draw::where(['event_id' => $santa->id, 'receiver_id' => $this->mamie->id])->value('giver_id'));

        $this->actingAs($this->mamie)->post(route('lists.publish', $list), ['state' => 1, 'notify' => 1]);

        Mail::assertQueued(\App\Mail\ListPublishedMail::class, 1);
        Mail::assertQueued(\App\Mail\ListPublishedMail::class, fn ($m) => $m->hasTo($giver->email));
    }

    public function test_christmas_stars_open_the_list_of_your_star_even_from_another_circle(): void
    {
        $other = Circle::create(['name' => 'Belle-famille', 'kind' => 'family', 'created_by' => $this->odile->id]);
        $bruno = User::factory()->create(['name' => 'Bruno']);
        $other->addMember($this->odile, Circle::ROLE_ORGANIZER);
        $other->addMember($this->david);
        $other->addMember($bruno);
        $this->actingAs($this->david)->post(route('events.store'), ['type' => 'christmas', 'name' => 'Noël', 'event_date' => '2027-12-25',
            'circles' => [$this->famille->id, $other->id], 'stars' => '1'])->assertSessionHasNoErrors();
        $noel = Event::firstOrFail();
        $this->assertTrue($noel->usesDraw());
        $this->assertSame(5, app(Draws::class)->draw($noel)); // les adultes des deux cercles
        // Bruno (belle-famille) a tiré Mamie (famille) : ils ne partagent aucun cercle.
        Draw::where('event_id', $noel->id)->delete();
        Draw::create(['event_id' => $noel->id, 'giver_id' => $bruno->id, 'receiver_id' => $this->mamie->id]);
        $list = GiftList::create(['event_id' => $noel->id, 'owner_id' => $this->mamie->id]);
        $list->publish();

        $v = app(\App\Domain\Visibility::class);
        $this->assertTrue($v->canView($bruno, $list));
        $this->assertFalse($v->canView($bruno, tap(GiftList::create(['event_id' => $noel->id, 'owner_id' => $this->sophie->id]))->publish()));
    }

    // --- Invités sans compte ------------------------------------------------------------------------------

    public function test_a_guest_reserves_with_a_first_name_and_cancels_with_a_personal_link(): void
    {
        $wedding = $this->event('wedding', Event::MODE_RECIPIENTS, [$this->david, $this->sophie]);
        $list = GiftList::create(['event_id' => $wedding->id, 'owner_id' => $this->david->id]);
        $item = $this->item($list, 'Service à thé');
        $this->item($list, 'Idée de Mamie', ['is_secret' => true, 'created_by' => $this->mamie->id]);
        $list->publish();

        $this->actingAs($this->sophie)->post(route('events.guests', $wedding))->assertSessionHas('ok');
        $token = $wedding->fresh()->guest_token;
        auth()->logout();

        $this->get(route('guests.show', $token))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Service à thé')->assertDontSee('Idée de Mamie');
        $this->get(route('guests.show', 'mauvais-lien'))->assertNotFound();

        $this->post(route('guests.reserve', [$token, $item]), ['guest_name' => 'Julie', 'guest_email' => 'julie@exemple.test'])->assertRedirect();
        $reservation = Reservation::firstOrFail();
        $this->assertNull($reservation->user_id);
        $link = null;
        Mail::assertQueued(GuestReservationMail::class, function ($m) use (&$link) {
            $link = $m->link;

            return $m->hasTo('julie@exemple.test');
        });
        // Un deuxième invité ne peut plus le prendre.
        $this->post(route('guests.reserve', [$token, $item]), ['guest_name' => 'Marc'])->assertSessionHas('err');

        // Les mariés : ni sur leur liste, ni sur l'aperçu du lien.
        $this->actingAs($this->david)->get(route('lists.show', [$wedding, $this->david]))->assertDontSee('Julie')->assertDontSee('Réservé');
        $this->actingAs($this->david)->get(route('guests.show', $token))->assertSee('Aperçu')->assertDontSee('Déjà réservé');
        auth()->logout();

        $this->get($link)->assertOk()->assertSee('Service à thé');
        $this->delete($link)->assertRedirect(route('guests.show', $token));
        $this->assertSame(0, Reservation::count());

        // Lien coupé : plus rien.
        $this->actingAs($this->david)->post(route('events.guests', $wedding), ['state' => 'off']);
        auth()->logout();
        $this->get(route('guests.show', $token))->assertNotFound();
    }

    public function test_only_types_with_guests_offer_the_guest_link(): void
    {
        $birthday = $this->event('birthday', Event::MODE_RECIPIENTS, [$this->sophie]);
        $this->actingAs($this->david)->post(route('events.guests', $birthday))->assertNotFound();
        $this->actingAs($this->mamie)->post(route('events.guests', $this->event('housewarming', Event::MODE_RECIPIENTS, [$this->sophie])))->assertForbidden();
    }

    // --- Rappels ------------------------------------------------------------------------------------------

    public function test_a_birthday_reminds_close_ones_once_three_weeks_before(): void
    {
        $birthday = $this->event('birthday', Event::MODE_RECIPIENTS, [$this->sophie], date: now()->addDays(21)->toDateString());
        $list = GiftList::create(['event_id' => $birthday->id, 'owner_id' => $this->sophie->id]);
        $this->item($list, 'Livre');
        $list->publish();

        $this->assertSame(3, app(Reminders::class)->run()); // David, Mamie, Odile
        Mail::assertQueued(EventReminderMail::class, fn ($m) => $m->kind === 'approach' && $m->hasTo($this->mamie->email));
        Mail::assertNotQueued(EventReminderMail::class, fn ($m) => $m->hasTo($this->sophie->email));
        $this->assertSame(0, app(Reminders::class)->run());
    }

    public function test_an_empty_saint_nicolas_list_reminds_the_parents(): void
    {
        $this->event('saint_nicolas', Event::MODE_RECIPIENTS, [$this->leo], date: now()->addDays(30)->toDateString());

        $this->assertSame(2, app(Reminders::class)->run());
        Mail::assertQueued(EventReminderMail::class, fn ($m) => $m->kind === 'empty' && $m->hasTo($this->david->email));
        Mail::assertQueued(EventReminderMail::class, fn ($m) => $m->kind === 'empty' && $m->hasTo($this->sophie->email));
    }

    // --- Liste permanente ---------------------------------------------------------------------------------

    public function test_you_can_pick_items_from_your_permanent_list_without_their_reservations(): void
    {
        $permanent = $this->event('permanent', Event::MODE_RECIPIENTS, [$this->sophie], date: null);
        $source = GiftList::create(['event_id' => $permanent->id, 'owner_id' => $this->sophie->id]);
        $livre = $this->item($source, 'Livre de cuisine', ['quantity' => 2]);
        $this->item($source, 'Idée de Mamie', ['is_secret' => true, 'created_by' => $this->mamie->id]);
        $source->publish();
        Reservation::create(['item_id' => $livre->id, 'user_id' => $this->mamie->id, 'kind' => 'full']);
        $birthday = $this->event('birthday', Event::MODE_RECIPIENTS, [$this->sophie]);
        $list = GiftList::create(['event_id' => $birthday->id, 'owner_id' => $this->sophie->id]);

        $this->actingAs($this->sophie)->get(route('lists.show', [$birthday, $this->sophie]))->assertSee('Piocher dans ma liste permanente');
        $this->get(route('lists.pick', $list))->assertOk()->assertSee('Livre de cuisine')->assertDontSee('Idée de Mamie');
        $this->post(route('lists.pick.store', $list), ['items' => [$livre->id]])->assertRedirect();

        $copy = $list->items()->firstOrFail();
        $this->assertSame(['Livre de cuisine', 2, 0], [$copy->title, $copy->quantity, $copy->reservations()->count()]);
        // Les autres ne peuvent pas piocher pour elle, mais voient le lien vers sa liste permanente.
        $this->actingAs($this->mamie)->get(route('lists.pick', $list))->assertNotFound();
        $list->publish();
        $this->get(route('lists.show', [$birthday, $this->sophie]))->assertSee('liste permanente');
    }

    // --- Outils -------------------------------------------------------------------------------------------

    private function event(string $type, string $mode, array $recipients, ?string $date = '2027-06-01'): Event
    {
        $event = Event::create(['type' => $type, 'name' => ucfirst($type), 'event_date' => $date, 'mode' => $mode, 'organizer_id' => $this->david->id]);
        $event->circles()->attach($this->famille->id);
        $event->recipients()->attach(collect($recipients)->pluck('id'));

        return $event;
    }

    private function birthList(): array
    {
        $birth = $this->event('birth', Event::MODE_RECIPIENTS, [$this->sophie]);
        $list = GiftList::create(['event_id' => $birth->id, 'owner_id' => $this->sophie->id]);
        $list->publish();

        return [$list, $birth];
    }

    private function item(GiftList $list, string $title, array $extra = []): Item
    {
        return Item::create($extra + ['gift_list_id' => $list->id, 'created_by' => $list->owner_id, 'title' => $title, 'priority' => 2]);
    }
}
