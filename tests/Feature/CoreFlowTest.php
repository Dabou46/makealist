<?php

namespace Tests\Feature;

use App\Domain\Invitations;
use App\Mail\InvitationMail;
use App\Mail\ListPublishedMail;
use App\Mail\LoginLinkMail;
use App\Models\Circle;
use App\Models\Event;
use App\Models\GiftList;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Le cœur de l'app, de bout en bout par les pages : connexion par lien magique, invitation, publication,
 * réservations et idées secrètes. Même famille que VisibilityTest : un Noël qui réunit deux cercles.
 *
 *   Cercle D : David, Sophie, Léo (enfant), Mamie
 *   Cercle C : David, Sophie, Léo (enfant), Odile
 *   Bruno : dans aucun cercle invité
 */
class CoreFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $david, $sophie, $leo, $mamie, $odile, $bruno;
    private Circle $familleD, $familleC;
    private Event $noel;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->david = User::factory()->create(['name' => 'David', 'email' => 'david@exemple.test']);
        $this->sophie = User::factory()->create(['name' => 'Sophie']);
        $this->mamie = User::factory()->create(['name' => 'Mamie']);
        $this->odile = User::factory()->create(['name' => 'Odile']);
        $this->bruno = User::factory()->create(['name' => 'Bruno']);
        $this->leo = User::factory()->managed()->create(['name' => 'Léo']);
        $this->leo->guardians()->attach([$this->david->id, $this->sophie->id]);

        $this->familleD = $this->circle('Famille D', [$this->david, $this->sophie, $this->leo, $this->mamie]);
        $this->familleC = $this->circle('Famille C', [$this->david, $this->sophie, $this->leo, $this->odile]);

        $this->noel = Event::create([
            'type' => 'christmas', 'name' => 'Noël 2027', 'event_date' => '2027-12-25',
            'mode' => Event::MODE_EVERYONE, 'organizer_id' => $this->david->id,
        ]);
        $this->noel->circles()->attach([$this->familleD->id, $this->familleC->id]);
    }

    // --- Connexion ---------------------------------------------------------------------------------------

    public function test_a_magic_link_logs_in_once_after_a_confirmation_page(): void
    {
        $this->post('/connexion', ['email' => 'DAVID@exemple.test'])->assertOk();

        $link = null;
        Mail::assertQueued(LoginLinkMail::class, function (LoginLinkMail $mail) use (&$link) {
            $link = $mail->link;

            return $mail->hasTo('david@exemple.test');
        });
        parse_str(parse_url($link, PHP_URL_QUERY), $query);

        // Ouvrir le lien ne connecte pas (les antivirus le visitent) : il faut confirmer.
        $this->get($link)->assertOk();
        $this->assertGuest();

        $this->post('/connexion/lien', ['t' => $query['t']])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->david);

        // Usage unique.
        $this->post('/deconnexion');
        $this->post('/connexion/lien', ['t' => $query['t']])->assertStatus(410);
        $this->assertGuest();
    }

    public function test_an_unknown_address_gets_the_same_page_and_no_email(): void
    {
        $this->post('/connexion', ['email' => 'inconnu@exemple.test'])->assertOk()->assertSee('inconnu@exemple.test');

        Mail::assertNothingQueued();
    }

    public function test_registering_creates_the_account_and_sends_a_link(): void
    {
        $this->post('/inscription', ['name' => 'Claire', 'email' => 'claire@exemple.test', 'terms' => '1'])->assertOk();

        $this->assertDatabaseHas('users', ['email' => 'claire@exemple.test', 'name' => 'Claire']);
        Mail::assertQueued(LoginLinkMail::class, fn ($mail) => $mail->hasTo('claire@exemple.test'));
        $this->assertGuest();
    }

    public function test_pages_require_a_login(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Mes achats');
        $this->get('/evenements/'.$this->noel->id)->assertRedirect('/connexion');
    }

    // --- Invitations -------------------------------------------------------------------------------------

    public function test_an_invitation_joins_the_circle_only_once_accepted(): void
    {
        $url = app(Invitations::class)->send($this->familleD, 'Tonton Paul', 'paul@exemple.test', $this->david);
        Mail::assertQueued(InvitationMail::class, fn ($mail) => $mail->hasTo('paul@exemple.test'));

        // Pas d'ajout sans consentement : rien n'existe tant que l'invitation n'est pas acceptée.
        $this->assertDatabaseMissing('users', ['email' => 'paul@exemple.test']);
        $this->get($url)->assertOk()->assertSee('Famille D');

        $this->post($url)->assertRedirect();

        $paul = User::where('email', 'paul@exemple.test')->firstOrFail();
        $this->assertAuthenticatedAs($paul);
        $this->assertTrue($this->familleD->hasMember($paul));
        $this->assertFalse($this->familleC->hasMember($paul));
    }

    // --- Publication -------------------------------------------------------------------------------------

    public function test_a_list_cannot_be_published_empty(): void
    {
        $list = $this->listOf($this->david);

        $this->actingAs($this->david)->post(route('lists.publish', $list), ['state' => 1, 'notify' => 1])
            ->assertSessionHas('err');

        $this->assertSame(GiftList::DRAFT, $list->refresh()->status);
    }

    public function test_the_first_publication_announces_the_list_once_to_both_circles(): void
    {
        $list = $this->listOf($this->david);
        $this->item($list, 'Vélo');

        $this->actingAs($this->david)->post(route('lists.publish', $list), ['state' => 1, 'notify' => 1]);

        $this->assertTrue($list->refresh()->isPublished());
        foreach ([$this->sophie, $this->mamie, $this->odile] as $user) {
            Mail::assertQueued(ListPublishedMail::class, fn ($mail) => $mail->hasTo($user->email));
        }
        Mail::assertNotQueued(ListPublishedMail::class, fn ($mail) => $mail->hasTo($this->david->email) || $mail->hasTo($this->bruno->email));
        Mail::assertQueuedCount(3);

        // Masquer puis republier ne renvoie pas d'annonce.
        $this->post(route('lists.publish', $list), ['state' => 0]);
        $this->assertFalse($list->refresh()->isPublished());
        $this->post(route('lists.publish', $list), ['state' => 1, 'notify' => 1]);
        Mail::assertQueuedCount(3);
    }

    public function test_a_parent_publishes_a_child_list(): void
    {
        $list = $this->listOf($this->leo);
        $this->item($list, 'Lego');

        $this->actingAs($this->sophie)->post(route('lists.publish', $list), ['state' => 1])->assertRedirect();
        $this->assertTrue($list->refresh()->isPublished());

        $this->actingAs($this->mamie)->post(route('lists.publish', $list), ['state' => 0])->assertForbidden();
        $this->assertTrue($list->refresh()->isPublished());
    }

    // --- Pages de liste : la surprise ----------------------------------------------------------------------

    public function test_the_owner_page_never_contains_reservations_nor_secret_ideas(): void
    {
        $list = $this->listOf($this->david, publish: true);
        $velo = $this->item($list, 'Vélo électrique');
        $this->item($list, 'Montre de plongée', secret: true, by: $this->mamie);
        $this->reserve($velo, $this->odile, Reservation::PART, 150, 'Je commande chez Décathlon');

        $page = $this->actingAs($this->david)->get(route('lists.show', [$this->noel, $this->david]))->assertOk();

        $page->assertSee('Vélo électrique')
            ->assertDontSee('Montre de plongée')
            ->assertDontSee('Odile')
            ->assertDontSee('Décathlon')
            ->assertDontSee(eur(150))
            ->assertDontSee('Réservé');
    }

    public function test_a_reader_sees_the_secret_idea_and_the_group_gift(): void
    {
        $list = $this->listOf($this->david, publish: true);
        $velo = $this->item($list, 'Vélo électrique');
        $this->item($list, 'Montre de plongée', secret: true, by: $this->mamie);
        $this->reserve($velo, $this->odile, Reservation::PART, 150);

        $this->actingAs($this->sophie)->get(route('lists.show', [$this->noel, $this->david]))
            ->assertOk()
            ->assertSee('Montre de plongée')
            ->assertSee('Odile');
    }

    public function test_a_circle_member_slips_a_secret_idea_into_a_draft(): void
    {
        $list = $this->listOf($this->david);
        $this->item($list, 'Brouillon pas prêt');

        // Mamie voit la page du brouillon, mais rien de ce que David y a mis.
        $this->actingAs($this->mamie)->get(route('lists.show', [$this->noel, $this->david]))
            ->assertOk()->assertDontSee('Brouillon pas prêt');

        $this->post(route('items.store', $list), ['title' => 'Écharpe en laine', 'price' => '25'])->assertRedirect();

        $idea = Item::where('title', 'Écharpe en laine')->firstOrFail();
        $this->assertTrue($idea->is_secret);
        $this->assertNull($idea->priority);

        // Odile (autre cercle partagé) la voit et peut la réserver, même sur le brouillon.
        $this->actingAs($this->odile)->get(route('lists.show', [$this->noel, $this->david]))
            ->assertOk()->assertSee('Écharpe en laine')->assertDontSee('Brouillon pas prêt');
        $this->post(route('items.reserve', $idea), ['kind' => 'full'])->assertSessionHas('party');

        // David, jamais.
        $this->actingAs($this->david)->get(route('lists.show', [$this->noel, $this->david]))
            ->assertOk()->assertDontSee('Écharpe en laine');
    }

    public function test_someone_outside_the_invited_circles_sees_nothing(): void
    {
        $list = $this->listOf($this->david, publish: true);
        $this->item($list, 'Vélo');

        $this->actingAs($this->bruno)->get(route('lists.show', [$this->noel, $this->david]))->assertForbidden();
        $this->actingAs($this->odile)->get(route('lists.show', [$this->noel, $this->mamie]))->assertNotFound();
    }

    // --- Réservations ------------------------------------------------------------------------------------

    public function test_a_gift_can_be_reserved_only_once(): void
    {
        $item = $this->item($this->listOf($this->david, publish: true), 'Vélo');

        $this->actingAs($this->sophie)->post(route('items.reserve', $item), ['kind' => 'full'])->assertSessionHas('party');
        $this->actingAs($this->mamie)->post(route('items.reserve', $item), ['kind' => 'full'])
            ->assertSessionHas('err', "Trop tard, quelqu'un vient de réserver ce cadeau.");
        $this->actingAs($this->mamie)->post(route('items.reserve', $item), ['kind' => 'part', 'amount' => '20'])
            ->assertSessionHas('err');

        $this->assertSame([$this->sophie->id], $item->reservations()->pluck('user_id')->all());
    }

    public function test_a_group_gift_takes_parts_until_declared_complete(): void
    {
        $item = $this->item($this->listOf($this->david, publish: true), 'Vélo');

        $this->actingAs($this->sophie)->post(route('items.reserve', $item), ['kind' => 'part', 'amount' => '400,50']);
        $this->actingAs($this->mamie)->post(route('items.reserve', $item), ['kind' => 'part', 'amount' => '100']);
        $this->actingAs($this->odile)->post(route('items.reserve', $item), ['kind' => 'full'])->assertSessionHas('err');
        $this->assertEquals(500.5, $item->reservations()->sum('amount'));

        // Seul un participant peut le déclarer complet.
        $this->actingAs($this->odile)->post(route('items.group', $item))->assertSessionHas('err');
        $this->actingAs($this->sophie)->post(route('items.group', $item))->assertSessionHas('ok');
        $this->actingAs($this->odile)->post(route('items.reserve', $item), ['kind' => 'part', 'amount' => '10'])
            ->assertSessionHas('err', 'Ce cadeau commun est déjà complet.');

        // Une fois tout le monde parti, le cadeau redevient libre et ouvert.
        $this->actingAs($this->sophie)->post(route('items.release', $item));
        $this->actingAs($this->mamie)->post(route('items.release', $item));
        $this->assertFalse($item->refresh()->group_closed);
        $this->assertSame(0, $item->reservations()->count());
    }

    public function test_the_owner_cannot_reserve_on_their_own_list_and_a_hidden_list_refuses_reservations(): void
    {
        $list = $this->listOf($this->david, publish: true);
        $item = $this->item($list, 'Vélo');

        $this->actingAs($this->david)->post(route('items.reserve', $item), ['kind' => 'full'])->assertNotFound();

        $list->forceFill(['status' => GiftList::HIDDEN])->save();
        $this->actingAs($this->sophie)->post(route('items.reserve', $item), ['kind' => 'full'])->assertNotFound();
        $this->assertSame(0, $item->reservations()->count());
    }

    public function test_my_purchases_lists_my_reservations_and_marks_them_bought(): void
    {
        $item = $this->item($this->listOf($this->david, publish: true), 'Vélo', price: 120);
        $reservation = $this->reserve($item, $this->sophie);

        $this->actingAs($this->sophie)->get(route('purchases'))->assertOk()->assertSee('Vélo')->assertSee(eur(120));
        $this->post(route('reservations.purchased', $reservation))->assertRedirect();
        $this->assertNotNull($reservation->refresh()->purchased_at);

        // La réservation de quelqu'un d'autre n'existe pas pour moi.
        $this->actingAs($this->mamie)->post(route('reservations.purchased', $reservation))->assertNotFound();
    }

    // --- Modifier les envies -----------------------------------------------------------------------------

    public function test_who_may_edit_an_item(): void
    {
        $list = $this->listOf($this->david, publish: true);
        $wish = $this->item($list, 'Vélo');
        $idea = $this->item($list, 'Montre', secret: true, by: $this->mamie);

        $this->actingAs($this->sophie)->get(route('items.edit', $wish))->assertForbidden();
        $this->actingAs($this->odile)->get(route('items.edit', $idea))->assertForbidden();
        $this->actingAs($this->mamie)->get(route('items.edit', $idea))->assertOk();
        // L'idée secrète n'existe pas pour David.
        $this->actingAs($this->david)->get(route('items.edit', $idea))->assertNotFound();
        $this->actingAs($this->david)->delete(route('items.destroy', $idea))->assertNotFound();

        $this->actingAs($this->david)->put(route('items.update', $wish), ['title' => 'Vélo cargo', 'priority' => 1])->assertRedirect();
        $this->assertSame('Vélo cargo', $wish->refresh()->title);
    }

    public function test_an_archived_event_is_read_only(): void
    {
        $list = $this->listOf($this->david, publish: true);
        $item = $this->item($list, 'Vélo');
        $this->noel->forceFill(['archived_at' => now()])->save();

        $this->actingAs($this->david)->get(route('lists.show', [$this->noel, $this->david]))->assertOk()->assertSee('Vélo');
        $this->post(route('items.store', $list), ['title' => 'Encore', 'priority' => 2])->assertForbidden();
        $this->put(route('items.update', $item), ['title' => 'Autre', 'priority' => 2])->assertForbidden();
        $this->actingAs($this->sophie)->post(route('items.reserve', $item), ['kind' => 'full'])->assertSessionHas('err');
    }

    // --- Outils ------------------------------------------------------------------------------------------

    private function circle(string $name, array $members): Circle
    {
        $circle = Circle::create(['name' => $name, 'kind' => 'family', 'created_by' => $members[0]->id]);
        foreach ($members as $i => $member) {
            $circle->addMember($member, $i === 0 ? Circle::ROLE_ORGANIZER : Circle::ROLE_MEMBER);
        }

        return $circle;
    }

    private function listOf(User $owner, bool $publish = false): GiftList
    {
        $list = GiftList::firstOrCreate(['event_id' => $this->noel->id, 'owner_id' => $owner->id])->refresh();
        if ($publish && ! $list->isPublished()) {
            $list->publish();
        }

        return $list;
    }

    private function item(GiftList $list, string $title, bool $secret = false, ?User $by = null, ?float $price = null): Item
    {
        return Item::create([
            'gift_list_id' => $list->id,
            'created_by' => ($by ?? $list->owner)->id,
            'title' => $title,
            'is_secret' => $secret,
            'priority' => $secret ? null : 2,
            'price' => $price,
        ]);
    }

    private function reserve(Item $item, User $by, string $kind = Reservation::FULL, ?float $amount = null, ?string $note = null): Reservation
    {
        return Reservation::create(['item_id' => $item->id, 'user_id' => $by->id, 'kind' => $kind, 'amount' => $amount, 'note' => $note]);
    }
}
