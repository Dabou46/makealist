<?php

namespace Tests\Feature;

use App\Domain\ItemRemoval;
use App\Domain\Visibility;
use App\Models\Circle;
use App\Models\Event;
use App\Models\GiftList;
use App\Models\Item;
use App\Models\Reservation;
use App\Models\Thread;
use App\Models\User;
use App\Notifications\ReservedItemRemoved;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Les règles de surprise et de cloisonnement (docs/CONTEXTE.md, § 2), sur le cas réel de David :
 * un Noël qui réunit sa famille (cercle D) et celle de sa compagne (cercle C).
 *
 *   Cercle D : David, Sophie, Léo (enfant), Mamie
 *   Cercle C : David, Sophie, Léo (enfant), Odile
 *   Cercle X (non invité au Noël) : Mamie, Bruno
 */
class VisibilityTest extends TestCase
{
    use RefreshDatabase;

    private Visibility $v;
    private User $david, $sophie, $leo, $mamie, $odile, $bruno;
    private Circle $familleD, $familleC, $amis;
    private Event $noel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->v = app(Visibility::class);

        [$this->david, $this->sophie, $this->mamie, $this->odile, $this->bruno] = User::factory()->count(5)->create()->all();
        $this->leo = User::factory()->managed()->create(['name' => 'Léo']);
        $this->leo->guardians()->attach([$this->david->id, $this->sophie->id]);

        $this->familleD = $this->circle('Famille D', [$this->david, $this->sophie, $this->leo, $this->mamie]);
        $this->familleC = $this->circle('Famille C', [$this->david, $this->sophie, $this->leo, $this->odile]);
        $this->amis = $this->circle('Amis', [$this->mamie, $this->bruno]);

        $this->noel = Event::create([
            'type' => 'christmas', 'name' => 'Noël 2027', 'event_date' => '2027-12-25',
            'mode' => Event::MODE_EVERYONE, 'organizer_id' => $this->david->id,
        ]);
        $this->noel->circles()->attach([$this->familleD->id, $this->familleC->id]);
    }

    public function test_a_list_is_born_as_a_draft_visible_only_to_those_who_manage_it(): void
    {
        $list = $this->listOf($this->david, publish: false);

        $this->assertSame(GiftList::DRAFT, $list->status);
        $this->assertTrue($this->v->canView($this->david, $list));
        $this->assertFalse($this->v->canView($this->sophie, $list));
        $this->assertFalse($this->v->canView($this->mamie, $list));

        $list->publish();

        $this->assertTrue($this->v->canView($this->sophie, $list));
        $this->assertTrue($this->v->canView($this->mamie, $list));
    }

    public function test_a_list_is_visible_from_each_invited_circle_the_reader_shares_with_its_owner(): void
    {
        $david = $this->listOf($this->david);
        $mamie = $this->listOf($this->mamie);
        $odile = $this->listOf($this->odile);

        // David est dans les deux cercles : Mamie (D) et Odile (C) voient sa liste.
        $this->assertTrue($this->v->canView($this->mamie, $david));
        $this->assertTrue($this->v->canView($this->odile, $david));
        // Mamie et Odile ne partagent aucun cercle : elles ne se voient pas.
        $this->assertFalse($this->v->canView($this->odile, $mamie));
        $this->assertFalse($this->v->canView($this->mamie, $odile));
        $this->assertCount(0, $this->v->visibleItems($this->odile, $mamie));
    }

    public function test_a_circle_not_invited_to_the_event_gives_no_access(): void
    {
        $mamie = $this->listOf($this->mamie);
        $this->item($mamie, 'Écharpe');

        // Bruno partage le cercle « Amis » avec Mamie, mais ce cercle n'est pas invité au Noël.
        $this->assertFalse($this->v->canView($this->bruno, $mamie));
        $this->assertCount(0, $this->v->visibleItems($this->bruno, $mamie));
        $this->assertFalse($this->v->canAddSecretIdea($this->bruno, $mamie));
    }

    public function test_the_owner_never_loads_reservations_nor_secret_ideas(): void
    {
        $list = $this->listOf($this->david);
        $wish = $this->item($list, 'Livre');
        $this->reserve($wish, $this->mamie);
        $this->item($list, 'Montre', secret: true, by: $this->sophie);

        $seen = $this->v->visibleItems($this->david, $list);

        $this->assertSame(['Livre'], $seen->pluck('title')->all());
        $this->assertTrue($seen->first()->relationLoaded('reservations'));
        $this->assertCount(0, $seen->first()->reservations);
        $this->assertNull($this->v->reserverNameFor($this->david, $wish->reservations()->first(), $list));

        // Les autres voient tout.
        $forSophie = $this->v->visibleItems($this->sophie, $list);
        $this->assertSame(['Livre', 'Montre'], $forSophie->pluck('title')->all());
        $this->assertCount(1, $forSophie->first()->reservations);
    }

    public function test_guardians_manage_a_child_list_and_see_its_reservations_and_secret_ideas(): void
    {
        $list = $this->listOf($this->leo, publish: false);
        $wish = $this->item($list, 'Lego', by: $this->sophie);
        $this->item($list, 'Vélo', secret: true, by: $this->mamie);
        $this->reserve($wish, $this->odile);

        $this->assertTrue($this->v->canManage($this->david, $list));
        $this->assertTrue($this->v->canView($this->david, $list));
        $seen = $this->v->visibleItems($this->david, $list);
        $this->assertSame(['Lego', 'Vélo'], $seen->pluck('title')->all());
        $this->assertCount(1, $seen->first()->reservations);
    }

    public function test_on_a_draft_circle_members_only_see_secret_ideas_and_can_add_some(): void
    {
        $list = $this->listOf($this->david, publish: false);
        $this->item($list, 'Livre');
        $this->item($list, 'Montre', secret: true, by: $this->sophie);

        $this->assertTrue($this->v->canAddSecretIdea($this->mamie, $list));
        $this->assertFalse($this->v->canAddSecretIdea($this->david, $list));
        $this->assertSame(['Montre'], $this->v->visibleItems($this->mamie, $list)->pluck('title')->all());
    }

    public function test_who_reserved_is_shown_only_to_oneself_to_gift_partners_or_with_the_right(): void
    {
        $list = $this->listOf($this->david);
        $full = $this->reserve($this->item($list, 'Livre'), $this->mamie);
        $part = $this->reserve($this->item($list, 'Vélo'), $this->odile, Reservation::PART, 30);

        $this->assertNull($this->v->reserverNameFor($this->sophie, $full, $list));
        $this->assertSame($this->mamie->name, $this->v->reserverNameFor($this->mamie, $full, $list));
        $this->assertSame($this->odile->name, $this->v->reserverNameFor($this->sophie, $part, $list));

        $this->familleC->grant($this->sophie, Visibility::SEE_RESERVATIONS);
        $this->assertSame($this->mamie->name, $this->v->reserverNameFor($this->sophie, $full, $list));
    }

    public function test_the_who_gives_what_right_is_per_circle_and_never_covers_ones_own_lists(): void
    {
        $this->familleC->grant($this->sophie, Visibility::SEE_RESERVATIONS);
        $this->familleD->grant($this->david, Visibility::SEE_RESERVATIONS);

        // Accordé dans C : vaut pour la liste de David (partagée via C)…
        $this->assertTrue($this->v->canSeeReservers($this->sophie, $this->listOf($this->david)));
        // …mais pas pour celle de Mamie, que Sophie ne partage que via D.
        $this->assertFalse($this->v->canSeeReservers($this->sophie, $this->listOf($this->mamie)));
        // Jamais sur sa propre liste, ni sur celle d'un enfant qu'on gère.
        $this->assertFalse($this->v->canSeeReservers($this->david, $this->listOf($this->david)));
        $this->assertFalse($this->v->canSeeReservers($this->david, $this->listOf($this->leo)));
        $this->assertCount(0, $this->v->privilegedOverview($this->david, $this->listOf($this->david)));
    }

    public function test_the_privileged_view_of_an_unpublished_list_shows_only_reserved_items(): void
    {
        $this->familleD->grant($this->david, Visibility::SEE_RESERVATIONS);
        $list = $this->listOf($this->mamie);
        $this->reserve($this->item($list, 'Écharpe'), $this->sophie);
        $this->item($list, 'Plaid');

        $list->update(['status' => GiftList::HIDDEN]);

        $this->assertSame(['Écharpe'], $this->v->privilegedOverview($this->david, $list)->pluck('title')->all());
    }

    public function test_an_anonymous_author_never_reaches_the_recipient_side(): void
    {
        $list = $this->listOf($this->david);
        $thread = Thread::create(['gift_list_id' => $list->id, 'asker_id' => $this->mamie->id, 'anonymous' => true]);

        $this->assertNull($this->v->askerNameFor($this->david, $thread));
        $this->assertNull($this->v->askerNameFor($this->sophie, $thread));
        $this->assertSame($this->mamie->name, $this->v->askerNameFor($this->mamie, $thread));
        $this->assertArrayNotHasKey('asker_id', $thread->toArray());

        $signed = Thread::create(['gift_list_id' => $list->id, 'asker_id' => $this->mamie->id, 'anonymous' => false]);
        $this->assertSame($this->mamie->name, $this->v->askerNameFor($this->david, $signed));
    }

    public function test_removing_a_wish_says_the_same_thing_whether_reserved_or_not_and_warns_only_reservers(): void
    {
        Notification::fake();
        $list = $this->listOf($this->david);
        $reserved = $this->item($list, 'Livre');
        $this->reserve($reserved, $this->mamie);
        $free = $this->item($list, 'Plaid');

        $removal = app(ItemRemoval::class);
        $this->assertSame($removal->remove($this->david, $free), $removal->remove($this->david, $reserved));

        Notification::assertSentTo($this->mamie, ReservedItemRemoved::class);
        Notification::assertNotSentTo($this->david, ReservedItemRemoved::class);
        $this->assertSoftDeleted($reserved);
    }

    public function test_a_birthday_only_accepts_lists_from_its_recipients(): void
    {
        $anniv = Event::create([
            'type' => 'birthday', 'name' => 'Les 40 ans de Sophie', 'event_date' => '2027-03-14',
            'mode' => Event::MODE_RECIPIENTS, 'organizer_id' => $this->david->id,
        ]);
        $anniv->circles()->attach($this->familleC->id);
        $anniv->recipients()->attach($this->sophie->id);

        $this->assertTrue($anniv->acceptsListFrom($this->sophie));
        $this->assertFalse($anniv->acceptsListFrom($this->odile));
        $this->assertTrue($this->noel->acceptsListFrom($this->odile));
        $this->assertFalse($this->noel->acceptsListFrom($this->bruno));
    }

    public function test_a_module_can_open_a_list_outside_shared_circles(): void
    {
        $list = $this->listOf($this->odile);
        $this->assertFalse($this->v->canView($this->mamie, $list));

        // Comme le futur module stars : Mamie a tiré Odile au sort.
        $this->v->grantFromModule(fn (User $viewer, GiftList $l) => $viewer->is($this->mamie) && $l->owner_id === $this->odile->id);

        $this->assertTrue($this->v->canView($this->mamie, $list));
        $this->assertFalse($this->v->canView($this->bruno, $list));
    }

    private function circle(string $name, array $members): Circle
    {
        $circle = Circle::create(['name' => $name, 'kind' => 'family', 'created_by' => $members[0]->id]);
        foreach ($members as $i => $member) {
            $circle->addMember($member, $i === 0 ? Circle::ROLE_ORGANIZER : Circle::ROLE_MEMBER);
        }

        return $circle;
    }

    private function listOf(User $owner, bool $publish = true): GiftList
    {
        $list = GiftList::firstOrCreate(['event_id' => $this->noel->id, 'owner_id' => $owner->id])->refresh();
        if ($publish && ! $list->isPublished()) {
            $list->publish();
        }

        return $list;
    }

    private function item(GiftList $list, string $title, bool $secret = false, ?User $by = null): Item
    {
        return Item::create([
            'gift_list_id' => $list->id,
            'created_by' => ($by ?? $list->owner)->id,
            'title' => $title,
            'is_secret' => $secret,
            'priority' => $secret ? null : 2,
        ]);
    }

    private function reserve(Item $item, User $by, string $kind = Reservation::FULL, ?float $amount = null): Reservation
    {
        return Reservation::create(['item_id' => $item->id, 'user_id' => $by->id, 'kind' => $kind, 'amount' => $amount]);
    }
}
