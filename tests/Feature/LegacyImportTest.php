<?php

namespace Tests\Feature;

use App\Domain\Visibility;
use App\Models\Circle;
use App\Models\Event;
use App\Models\GiftList;
use App\Models\Item;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Reprise de xmas.foxlab.be, sur une base familiale fictive (les prénoms du README legacy) :
 *
 *   Famille D : David (gestionnaire), Sophie, Léo (enfant de David et Sophie), Mamie
 *   Famille C : David, Sophie, Léo, Odile
 *   Édition « Noël 2026 »
 */
class LegacyImportTest extends TestCase
{
    use RefreshDatabase;

    private const DAVID = 1, SOPHIE = 2, LEO = 3, MAMIE = 4, ODILE = 5;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.legacy' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false,
        ]]);
        DB::purge('legacy');
        $this->createLegacySchema();
        $this->seedLegacy();
    }

    public function test_dry_run_reads_everything_but_keeps_nothing(): void
    {
        $this->artisan('makealist:import-legacy')->assertSuccessful();

        $this->assertSame(0, User::count());
        $this->assertSame(0, Item::withTrashed()->count());
    }

    public function test_people_families_and_children_become_users_circles_and_managed_profiles(): void
    {
        $this->import();

        $this->assertSame(5, User::count());
        $leo = $this->user(self::LEO);
        $this->assertTrue($leo->is_managed);
        $this->assertNull($leo->email);
        $this->assertEqualsCanonicalizing(
            [$this->user(self::DAVID)->id, $this->user(self::SOPHIE)->id], $leo->guardians->pluck('id')->all());
        $this->assertSame('david@example.test', $this->user(self::DAVID)->email);

        $familleD = Circle::where('legacy_family_id', 1)->firstOrFail();
        $this->assertSame('Famille D', $familleD->name);
        $this->assertSame(4, $familleD->members()->count());
        $this->assertTrue($familleD->isOrganizer($this->user(self::DAVID)));
        $this->assertFalse($familleD->isOrganizer($this->user(self::SOPHIE)));

        // « Qui offre quoi » : accordé au gestionnaire dans chacun de ses cercles, pas à Sophie (non gestionnaire).
        $this->assertTrue($familleD->hasPermission($this->user(self::DAVID), Visibility::SEE_RESERVATIONS));
        $this->assertFalse($familleD->hasPermission($this->user(self::SOPHIE), Visibility::SEE_RESERVATIONS));
    }

    public function test_the_edition_becomes_a_christmas_event_open_to_every_family(): void
    {
        $this->import();

        $noel = Event::where('legacy_id', 1)->firstOrFail();
        $this->assertSame('christmas', $noel->type);
        $this->assertSame('2026-12-25', $noel->event_date->toDateString());
        $this->assertSame(Event::MODE_EVERYONE, $noel->mode);
        $this->assertSame(2, $noel->circles()->count());
        $this->assertTrue($noel->hasModule('advent'));
    }

    public function test_lists_items_reservations_and_dates_are_carried_over(): void
    {
        $this->import();
        $noel = Event::where('legacy_id', 1)->firstOrFail();
        $list = fn (int $owner) => GiftList::where(['event_id' => $noel->id, 'owner_id' => $this->user($owner)->id])->firstOrFail();

        $this->assertSame(GiftList::PUBLISHED, $list(self::SOPHIE)->status);
        $this->assertNotNull($list(self::SOPHIE)->announced_at);
        $this->assertSame(GiftList::DRAFT, $list(self::MAMIE)->status);  // aucun statut : brouillon
        $this->assertSame(GiftList::HIDDEN, $list(self::ODILE)->status); // publiée puis masquée

        $livre = Item::where('legacy_id', 10)->firstOrFail();
        $this->assertSame(1, $livre->priority);
        $this->assertSame('24.90', $livre->price);
        // 14:30 à Bruxelles en novembre = 13:30 UTC.
        $this->assertSame('2026-11-02 13:30:00', $livre->created_at->toDateTimeString());

        $secret = Item::where('legacy_id', 12)->firstOrFail();
        $this->assertTrue($secret->is_secret);
        $this->assertNull($secret->priority); // pas de niveau d'envie sur une idée secrète

        $this->assertSoftDeleted(Item::withTrashed()->where('legacy_id', 13)->firstOrFail());

        $resa = $livre->reservations()->firstOrFail();
        $this->assertSame($this->user(self::MAMIE)->id, $resa->user_id);
        $this->assertNotNull($resa->purchased_at);
        $this->assertSame(2, Item::where('legacy_id', 11)->firstOrFail()->reservations()->where('kind', 'part')->count());
    }

    public function test_surprise_rules_still_hold_on_imported_data(): void
    {
        $this->import();
        $v = app(Visibility::class);
        $noel = Event::where('legacy_id', 1)->firstOrFail();
        $sophieList = GiftList::where(['event_id' => $noel->id, 'owner_id' => $this->user(self::SOPHIE)->id])->firstOrFail();

        // Sophie ne voit ni l'idée secrète ni aucune réservation sur sa propre liste.
        $mine = $v->visibleItems($this->user(self::SOPHIE), $sophieList);
        $this->assertEqualsCanonicalizing([10, 11], $mine->pluck('legacy_id')->all());
        $this->assertTrue($mine->every(fn (Item $i) => $i->reservations->isEmpty()));

        // Odile, de l'autre famille de Sophie, voit tout, réservations comprises.
        $theirs = $v->visibleItems($this->user(self::ODILE), $sophieList);
        $this->assertEqualsCanonicalizing([10, 11, 12], $theirs->pluck('legacy_id')->all());
        $this->assertSame(1, $theirs->firstWhere('legacy_id', 10)->reservations->count());

        // Le brouillon de Mamie reste invisible des autres.
        $mamieList = GiftList::where(['event_id' => $noel->id, 'owner_id' => $this->user(self::MAMIE)->id])->firstOrFail();
        $this->assertFalse($v->canView($this->user(self::SOPHIE), $mamieList));

        // Le fil anonyme ne livre pas le nom de son auteur à Sophie.
        $thread = Thread::where('legacy_id', 1)->firstOrFail();
        $this->assertSame($sophieList->id, $thread->gift_list_id);
        $this->assertSame(2, $thread->messages()->count());
        $this->assertNull($v->askerNameFor($this->user(self::SOPHIE), $thread));
    }

    public function test_running_it_again_updates_without_duplicates_and_follows_cancellations(): void
    {
        $this->import();
        DB::connection('legacy')->table('reservations')->where(['item_id' => 11, 'user_id' => self::ODILE])->delete();
        DB::connection('legacy')->table('items')->where('id', 10)->update(['title' => 'Un livre de cuisine']);

        $this->import();

        $this->assertSame(5, User::count());
        $this->assertSame(2, Circle::count());
        $this->assertSame(1, Event::count());
        $this->assertSame(5, Item::withTrashed()->count());
        $this->assertSame('Un livre de cuisine', Item::where('legacy_id', 10)->value('title'));
        $this->assertSame(1, Item::where('legacy_id', 11)->firstOrFail()->reservations()->count());
        $this->assertSame(2, DB::table('messages')->count());
    }

    public function test_an_account_already_created_in_makealist_is_matched_by_email(): void
    {
        $david = User::factory()->create(['name' => 'David G.', 'email' => 'DAVID@example.test']);
        $own = Circle::create(['name' => 'Amis', 'kind' => 'friends', 'created_by' => $david->id]);
        $own->addMember($david, Circle::ROLE_ORGANIZER);

        $this->import();

        $this->assertSame(5, User::count());
        $this->assertSame(1, $david->fresh()->legacy_id);
        $this->assertSame('David G.', $david->fresh()->name);
        $this->assertTrue($own->fresh()->exists); // ce qui a été créé dans Makealist n'est pas touché
        $this->assertSame(3, $david->circles()->count());
    }

    private function import(): void
    {
        $this->artisan('makealist:import-legacy', ['--write' => true])->assertSuccessful();
    }

    private function user(int $legacyId): User
    {
        return User::where('legacy_id', $legacyId)->firstOrFail();
    }

    /** Sous-ensemble de legacy/database/schema.sql utilisé par l'import. */
    private function createLegacySchema(): void
    {
        $s = Schema::connection('legacy');
        $s->create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->nullable(); $t->boolean('is_admin')->default(false);
            $t->boolean('is_child')->default(false); $t->boolean('notify_email')->default(true);
            $t->dateTime('created_at'); $t->dateTime('last_login_at')->nullable();
        });
        $s->create('families', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        $s->create('family_user', fn (Blueprint $t) => [$t->integer('family_id'), $t->integer('user_id')]);
        $s->create('guardians', fn (Blueprint $t) => [$t->integer('child_id'), $t->integer('guardian_id')]);
        $s->create('events', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->date('event_date'); $t->boolean('archived')->default(false); $t->dateTime('created_at');
        });
        $s->create('items', function (Blueprint $t) {
            $t->id(); $t->integer('event_id'); $t->integer('owner_id'); $t->integer('created_by'); $t->string('title');
            $t->text('description')->nullable(); $t->decimal('price', 8, 2)->nullable(); $t->string('url')->nullable();
            $t->string('shop')->nullable(); $t->string('image_url')->nullable(); $t->integer('priority')->default(2);
            $t->boolean('is_secret')->default(false); $t->boolean('group_closed')->default(false);
            $t->dateTime('deleted_at')->nullable(); $t->dateTime('created_at'); $t->dateTime('updated_at');
        });
        $s->create('reservations', function (Blueprint $t) {
            $t->id(); $t->integer('item_id'); $t->integer('user_id'); $t->string('kind')->default('full');
            $t->decimal('amount', 8, 2)->nullable(); $t->string('note')->nullable(); $t->boolean('purchased')->default(false);
            $t->dateTime('created_at');
        });
        $s->create('list_status', function (Blueprint $t) {
            $t->integer('owner_id'); $t->integer('event_id'); $t->boolean('published')->default(false);
            $t->dateTime('published_at')->nullable(); $t->dateTime('updated_at');
        });
        $s->create('list_announcements', function (Blueprint $t) {
            $t->integer('owner_id'); $t->integer('event_id'); $t->integer('sent_by'); $t->dateTime('sent_at'); $t->integer('recipients');
        });
        $s->create('threads', function (Blueprint $t) {
            $t->id(); $t->integer('event_id'); $t->integer('item_id')->nullable(); $t->integer('owner_id'); $t->integer('asker_id');
            $t->boolean('anonymous')->default(true); $t->dateTime('created_at'); $t->dateTime('last_at');
        });
        $s->create('messages', function (Blueprint $t) {
            $t->id(); $t->integer('thread_id'); $t->integer('author_id'); $t->text('body'); $t->dateTime('created_at');
        });
        $s->create('thread_reads', fn (Blueprint $t) => [$t->integer('thread_id'), $t->integer('user_id'), $t->dateTime('read_at')]);
        $s->create('reminder_log', function (Blueprint $t) {
            $t->integer('user_id'); $t->integer('event_id'); $t->string('kind'); $t->dateTime('sent_at');
        });
        $s->create('user_permissions', fn (Blueprint $t) => [$t->integer('user_id'), $t->string('permission')]);
    }

    private function seedLegacy(): void
    {
        $db = DB::connection('legacy');
        $at = '2026-11-02 14:30:00';
        $db->table('users')->insert([
            ['id' => self::DAVID, 'name' => 'David', 'email' => 'david@example.test', 'is_admin' => 1, 'is_child' => 0, 'created_at' => $at],
            ['id' => self::SOPHIE, 'name' => 'Sophie', 'email' => 'sophie@example.test', 'is_admin' => 0, 'is_child' => 0, 'created_at' => $at],
            ['id' => self::LEO, 'name' => 'Léo', 'email' => null, 'is_admin' => 0, 'is_child' => 1, 'created_at' => $at],
            ['id' => self::MAMIE, 'name' => 'Mamie', 'email' => 'mamie@example.test', 'is_admin' => 0, 'is_child' => 0, 'created_at' => $at],
            ['id' => self::ODILE, 'name' => 'Odile', 'email' => 'odile@example.test', 'is_admin' => 0, 'is_child' => 0, 'created_at' => $at],
        ]);
        $db->table('families')->insert([['id' => 1, 'name' => 'Famille D'], ['id' => 2, 'name' => 'Famille C']]);
        foreach ([1 => [1, 2, 3, 4], 2 => [1, 2, 3, 5]] as $family => $members) {
            foreach ($members as $m) {
                $db->table('family_user')->insert(['family_id' => $family, 'user_id' => $m]);
            }
        }
        $db->table('guardians')->insert([['child_id' => self::LEO, 'guardian_id' => self::DAVID], ['child_id' => self::LEO, 'guardian_id' => self::SOPHIE]]);
        $db->table('user_permissions')->insert([
            ['user_id' => self::DAVID, 'permission' => 'see_reservations'],
            ['user_id' => self::SOPHIE, 'permission' => 'see_reservations'], // sans effet : Sophie n'est pas gestionnaire
        ]);
        $db->table('events')->insert(['id' => 1, 'name' => 'Noël 2026', 'event_date' => '2026-12-25', 'archived' => 0, 'created_at' => $at]);

        $item = fn (int $id, int $owner, int $by, string $title, array $more = []) => $more + [
            'id' => $id, 'event_id' => 1, 'owner_id' => $owner, 'created_by' => $by, 'title' => $title,
            'priority' => 2, 'is_secret' => 0, 'created_at' => $at, 'updated_at' => $at,
        ];
        foreach ([
            $item(10, self::SOPHIE, self::SOPHIE, 'Un livre', ['priority' => 1, 'price' => 24.90]),
            $item(11, self::SOPHIE, self::SOPHIE, 'Un vélo', ['price' => 300, 'priority' => 3]),
            $item(12, self::SOPHIE, self::MAMIE, 'Une écharpe', ['is_secret' => 1]),
            $item(13, self::SOPHIE, self::SOPHIE, 'Un parapluie', ['deleted_at' => $at]),
            $item(20, self::MAMIE, self::MAMIE, 'Des graines'),
        ] as $row) {
            $db->table('items')->insert($row);
        }
        $db->table('reservations')->insert([
            ['item_id' => 10, 'user_id' => self::MAMIE, 'kind' => 'full', 'amount' => null, 'purchased' => 1, 'created_at' => $at],
            ['item_id' => 11, 'user_id' => self::DAVID, 'kind' => 'part', 'amount' => 150, 'purchased' => 0, 'created_at' => $at],
            ['item_id' => 11, 'user_id' => self::ODILE, 'kind' => 'part', 'amount' => 150, 'purchased' => 0, 'created_at' => $at],
        ]);
        $db->table('list_status')->insert([
            ['owner_id' => self::SOPHIE, 'event_id' => 1, 'published' => 1, 'published_at' => $at, 'updated_at' => $at],
            ['owner_id' => self::ODILE, 'event_id' => 1, 'published' => 0, 'published_at' => $at, 'updated_at' => $at],
        ]);
        $db->table('list_announcements')->insert(['owner_id' => self::SOPHIE, 'event_id' => 1, 'sent_by' => self::SOPHIE, 'sent_at' => $at, 'recipients' => 3]);
        $db->table('threads')->insert(['id' => 1, 'event_id' => 1, 'item_id' => 11, 'owner_id' => self::SOPHIE, 'asker_id' => self::ODILE, 'anonymous' => 1, 'created_at' => $at, 'last_at' => $at]);
        $db->table('messages')->insert([
            ['id' => 1, 'thread_id' => 1, 'author_id' => self::ODILE, 'body' => 'Quelle couleur ?', 'created_at' => $at],
            ['id' => 2, 'thread_id' => 1, 'author_id' => self::SOPHIE, 'body' => 'Bleu, de préférence.', 'created_at' => $at],
        ]);
        $db->table('thread_reads')->insert(['thread_id' => 1, 'user_id' => self::SOPHIE, 'read_at' => $at]);
        $db->table('reminder_log')->insert(['user_id' => self::MAMIE, 'event_id' => 1, 'kind' => 'empty_45', 'sent_at' => $at]);
    }
}
