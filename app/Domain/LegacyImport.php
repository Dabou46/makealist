<?php

namespace App\Domain;

use App\Models\Event;
use App\Models\GiftList;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Reprise des données de la version familiale (xmas.foxlab.be, schéma legacy/database/schema.sql).
 *
 * membres → users (les enfants deviennent des profils gérés), parents → guardians,
 * familles → cercles, droits particuliers → droits dans chacun des cercles du membre,
 * éditions → événements Noël réunissant tous les cercles (une édition était commune à toutes les familles),
 * statut de publication → gift_lists, envies → items, réservations, messagerie (fils, messages, lectures),
 * annonces de liste et rappels déjà envoyés (pour ne pas les renvoyer).
 *
 * Non repris : sessions et jetons de connexion, notifications du site, historique des invitations,
 * calendrier de l'avent, tirage des stars et jeu des lutins (modules livrés pour Noël 2027).
 *
 * L'import peut être relancé : chaque ligne est retrouvée par son identifiant d'origine (legacy_id),
 * un membre déjà inscrit est retrouvé par son e-mail. La source fait foi pour ce qui en vient :
 * une réservation annulée entre-temps sur xmas.foxlab.be est retirée ici aussi.
 * Ce qui a été créé directement dans Makealist n'est jamais touché.
 *
 * Aucune règle de visibilité ici : les données sont seulement recopiées, les règles s'appliquent
 * ensuite par App\Domain\Visibility comme pour toute donnée.
 */
class LegacyImport
{
    /** @var array<int, int> id d'origine → id Makealist */
    private array $users = [];

    private array $circles = [];

    private array $events = [];

    private array $items = [];

    private array $threads = [];

    /** @var array<string, int> "événement:propriétaire" (ids d'origine) → gift_list_id */
    private array $lists = [];

    /** @var array<string, array{0:int,1:int}> compteurs : [lignes lues, lignes créées] */
    private array $report = [];

    private ?int $organizerId = null;

    public function __construct(private ConnectionInterface $source, private string $timezone = 'Europe/Brussels') {}

    /**
     * @param  list<int>|null  $eventIds  éditions à reprendre (toutes si null)
     * @return array<string, array{0:int,1:int}>
     */
    public function run(?array $eventIds = null): array
    {
        $this->importUsers();
        $this->importGuardians();
        $this->importCircles();
        $this->importPermissions();
        $this->importEvents($eventIds);
        $this->importLists();
        $this->importItems();
        $this->importReservations();
        $this->importMessaging();
        $this->importReminders();

        return $this->report;
    }

    private function importUsers(): void
    {
        foreach ($this->source->table('users')->orderBy('id')->get() as $u) {
            $email = $u->email ? mb_strtolower(trim($u->email)) : null;
            $existing = DB::table('users')->where('legacy_id', $u->id)->first()
                ?? ($email ? DB::table('users')->whereRaw('lower(email) = ?', [$email])->whereNull('legacy_id')->first() : null);

            $values = [
                'name' => $u->name,
                'is_managed' => (bool) $u->is_child,
                'notify_email' => (bool) $u->notify_email,
                'legacy_id' => $u->id,
            ];
            $lastLogin = $this->date($u->last_login_at);

            if ($existing) {
                // Un compte déjà créé dans Makealist garde son nom et son e-mail ; on complète seulement.
                DB::table('users')->where('id', $existing->id)->update([
                    'legacy_id' => $u->id,
                    'is_managed' => $existing->is_managed || $values['is_managed'],
                    'email' => $existing->email ?? $email,
                    'last_login_at' => max($existing->last_login_at, $lastLogin) ?: null,
                    'updated_at' => now(),
                ]);
                $this->users[$u->id] = $existing->id;
                $this->count('membres', false);
            } else {
                $this->users[$u->id] = DB::table('users')->insertGetId($values + [
                    'email' => $u->is_child ? null : $email,
                    'email_verified_at' => null,
                    'last_login_at' => $lastLogin,
                    'created_at' => $this->date($u->created_at) ?? now(),
                    'updated_at' => now(),
                ]);
                $this->count('membres', true);
            }

            if ($u->is_admin && $this->organizerId === null) {
                $this->organizerId = $this->users[$u->id];
            }
        }
        $this->organizerId ??= reset($this->users) ?: null;
    }

    private function importGuardians(): void
    {
        foreach ($this->source->table('guardians')->get() as $g) {
            if (isset($this->users[$g->child_id], $this->users[$g->guardian_id])) {
                $created = DB::table('guardians')->insertOrIgnore([
                    'child_id' => $this->users[$g->child_id], 'guardian_id' => $this->users[$g->guardian_id],
                ]);
                $this->count('parents d\'enfants', $created > 0);
            }
        }
    }

    private function importCircles(): void
    {
        $admins = $this->source->table('users')->where('is_admin', 1)->pluck('id')->all();

        foreach ($this->source->table('families')->orderBy('id')->get() as $f) {
            $this->circles[$f->id] = $this->upsert('familles → cercles', 'circles', ['legacy_family_id' => $f->id],
                ['name' => $f->name, 'updated_at' => now()],
                ['kind' => 'family', 'created_by' => $this->organizerId, 'created_at' => now()]);
        }

        foreach ($this->source->table('family_user')->get() as $m) {
            if (! isset($this->circles[$m->family_id], $this->users[$m->user_id])) {
                continue;
            }
            $created = DB::table('circle_members')->insertOrIgnore([
                'circle_id' => $this->circles[$m->family_id],
                'user_id' => $this->users[$m->user_id],
                'role' => in_array($m->user_id, $admins) ? 'organizer' : 'member',
                'joined_at' => now(),
            ]);
            $this->count('membres des cercles', $created > 0);
        }
    }

    /** Un droit particulier ne valait que pour un gestionnaire (legacy/app/lib/permissions.php). */
    private function importPermissions(): void
    {
        if (! $this->source->getSchemaBuilder()->hasTable('user_permissions')) {
            return;
        }
        $map = ['see_reservations' => Visibility::SEE_RESERVATIONS, 'see_leaderboard' => Visibility::SEE_RANKING];
        $rows = $this->source->table('user_permissions as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('u.is_admin', 1)->select('p.user_id', 'p.permission')->get();

        foreach ($rows as $p) {
            if (! isset($map[$p->permission], $this->users[$p->user_id])) {
                continue;
            }
            $families = $this->source->table('family_user')->where('user_id', $p->user_id)->pluck('family_id');
            foreach ($families as $familyId) {
                $created = DB::table('circle_member_permissions')->insertOrIgnore([
                    'circle_id' => $this->circles[$familyId], 'user_id' => $this->users[$p->user_id],
                    'permission' => $map[$p->permission], 'granted_by' => null, 'created_at' => now(),
                ]);
                $this->count('droits particuliers', $created > 0);
            }
        }
    }

    private function importEvents(?array $eventIds): void
    {
        $query = $this->source->table('events')->orderBy('id');
        if ($eventIds !== null) {
            $query->whereIn('id', $eventIds);
        }

        foreach ($query->get() as $e) {
            $archivedAt = DB::table('events')->where('legacy_id', $e->id)->value('archived_at');
            $id = $this->upsert('éditions → événements', 'events', ['legacy_id' => $e->id], [
                'type' => 'christmas',
                'name' => $e->name,
                'event_date' => $e->event_date,
                'mode' => Event::MODE_EVERYONE,
                'archived_at' => $e->archived ? ($archivedAt ?? now()) : null,
                'updated_at' => now(),
            ], ['organizer_id' => $this->organizerId, 'created_at' => $this->date($e->created_at) ?? now()], $created);
            if ($created) {
                foreach (Event::DEFAULT_MODULES['christmas'] as $module) {
                    DB::table('event_modules')->insertOrIgnore([
                        'event_id' => $id, 'module' => $module, 'enabled' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
            $this->events[$e->id] = $id;

            foreach ($this->circles as $circleId) {
                DB::table('event_circles')->insertOrIgnore(['event_id' => $id, 'circle_id' => $circleId]);
            }
        }
    }

    /** Une liste par personne et par édition : celles qui ont une envie, un statut, une annonce ou un fil. */
    private function importLists(): void
    {
        $schema = $this->source->getSchemaBuilder();
        $status = $schema->hasTable('list_status')
            ? $this->source->table('list_status')->get()->keyBy(fn ($r) => "{$r->event_id}:{$r->owner_id}") : collect();
        $announced = $schema->hasTable('list_announcements')
            ? $this->source->table('list_announcements')->get()->keyBy(fn ($r) => "{$r->event_id}:{$r->owner_id}") : collect();

        $keys = $this->source->table('items')->select('event_id', 'owner_id')->distinct()->get()
            ->map(fn ($r) => "{$r->event_id}:{$r->owner_id}")
            ->merge($status->keys())->merge($announced->keys());
        if ($schema->hasTable('threads')) {
            $keys = $keys->merge($this->source->table('threads')->select('event_id', 'owner_id')->distinct()->get()
                ->map(fn ($r) => "{$r->event_id}:{$r->owner_id}"));
        }

        foreach ($keys->unique() as $key) {
            [$eventId, $ownerId] = array_map('intval', explode(':', $key));
            if (! isset($this->events[$eventId], $this->users[$ownerId])) {
                continue;
            }
            $s = $status->get($key);
            // Sans statut : brouillon. Dépubliée après une publication : masquée (réservations conservées).
            $values = [
                'status' => match (true) {
                    $s && $s->published => GiftList::PUBLISHED,
                    $s && $s->published_at => GiftList::HIDDEN,
                    default => GiftList::DRAFT,
                },
                'published_at' => $this->date($s?->published_at),
                'announced_at' => $this->date($announced->get($key)?->sent_at),
                'updated_at' => now(),
            ];
            $this->lists[$key] = $this->upsert('listes', 'gift_lists',
                ['event_id' => $this->events[$eventId], 'owner_id' => $this->users[$ownerId]], $values, ['created_at' => now()]);
        }
    }

    private function importItems(): void
    {
        foreach ($this->source->table('items')->orderBy('id')->get() as $i) {
            $listId = $this->lists["{$i->event_id}:{$i->owner_id}"] ?? null;
            if (! $listId || ! isset($this->users[$i->created_by])) {
                continue;
            }
            $values = [
                'gift_list_id' => $listId,
                'created_by' => $this->users[$i->created_by],
                'title' => $i->title,
                'description' => $i->description,
                'price' => $i->price,
                'url' => $i->url,
                'shop' => $i->shop,
                'image_url' => $i->image_url,
                // Pas de niveau d'envie sur une idée secrète (cadrage V1).
                'priority' => $i->is_secret ? null : max(1, min(3, (int) $i->priority)),
                'is_secret' => (bool) $i->is_secret,
                'group_closed' => (bool) $i->group_closed,
                'deleted_at' => $this->date($i->deleted_at),
                'created_at' => $this->date($i->created_at) ?? now(),
                'updated_at' => $this->date($i->updated_at) ?? now(),
            ];
            $this->items[$i->id] = $this->upsert('envies', 'items', ['legacy_id' => $i->id], $values);
        }
    }

    private function importReservations(): void
    {
        $kept = [];
        foreach ($this->source->table('reservations')->orderBy('id')->get() as $r) {
            if (! isset($this->items[$r->item_id], $this->users[$r->user_id])) {
                continue;
            }
            $where = ['item_id' => $this->items[$r->item_id], 'user_id' => $this->users[$r->user_id]];
            $created = $this->date($r->created_at) ?? now();
            $values = [
                'kind' => $r->kind === 'part' ? 'part' : 'full',
                'amount' => $r->amount,
                'note' => $r->note,
                // La version familiale ne datait pas l'achat : la date de réservation en tient lieu.
                'purchased_at' => $r->purchased ? $created : null,
                'updated_at' => now(),
            ];
            $exists = DB::table('reservations')->where($where)->exists();
            $exists
                ? DB::table('reservations')->where($where)->update($values)
                : DB::table('reservations')->insert($where + $values + ['created_at' => $created]);
            $kept[$where['item_id']][] = $where['user_id'];
            $this->count('réservations', ! $exists);
        }

        // Annulée sur xmas.foxlab.be depuis un import précédent : retirée ici aussi.
        foreach ($this->items as $itemId) {
            $removed = DB::table('reservations')->where('item_id', $itemId)
                ->whereNotIn('user_id', $kept[$itemId] ?? [])->delete();
            for ($n = 0; $n < $removed; $n++) {
                $this->count('réservations annulées depuis le dernier import', false);
            }
        }
    }

    private function importMessaging(): void
    {
        $schema = $this->source->getSchemaBuilder();
        if (! $schema->hasTable('threads')) {
            return;
        }

        foreach ($this->source->table('threads')->orderBy('id')->get() as $t) {
            $listId = $this->lists["{$t->event_id}:{$t->owner_id}"] ?? null;
            if (! $listId || ! isset($this->users[$t->asker_id])) {
                continue;
            }
            $values = [
                'gift_list_id' => $listId,
                'item_id' => $t->item_id ? ($this->items[$t->item_id] ?? null) : null,
                'asker_id' => $this->users[$t->asker_id],
                'anonymous' => (bool) $t->anonymous,
                'last_at' => $this->date($t->last_at),
                'updated_at' => now(),
            ];
            if ($t->item_id && $values['item_id'] === null) {
                continue; // question sur une envie qui n'existe plus
            }
            $this->threads[$t->id] = $this->upsert('fils de messages', 'threads', ['legacy_id' => $t->id], $values,
                ['created_at' => $this->date($t->created_at) ?? now()]);
        }

        foreach ($this->source->table('messages')->orderBy('id')->get() as $m) {
            if (! isset($this->threads[$m->thread_id], $this->users[$m->author_id])) {
                continue;
            }
            $values = [
                'thread_id' => $this->threads[$m->thread_id],
                'author_id' => $this->users[$m->author_id],
                'body' => $m->body,
                'created_at' => $this->date($m->created_at) ?? now(),
                'updated_at' => $this->date($m->created_at) ?? now(),
            ];
            $this->upsert('messages', 'messages', ['legacy_id' => $m->id], $values);
        }

        if ($schema->hasTable('thread_reads')) {
            foreach ($this->source->table('thread_reads')->get() as $r) {
                if (isset($this->threads[$r->thread_id], $this->users[$r->user_id])) {
                    DB::table('thread_reads')->updateOrInsert(
                        ['thread_id' => $this->threads[$r->thread_id], 'user_id' => $this->users[$r->user_id]],
                        ['read_at' => $this->date($r->read_at) ?? now()],
                    );
                }
            }
        }
    }

    /** Les rappels déjà envoyés pour 2026 ne doivent pas repartir depuis Makealist. */
    private function importReminders(): void
    {
        if (! $this->source->getSchemaBuilder()->hasTable('reminder_log')) {
            return;
        }
        foreach ($this->source->table('reminder_log')->get() as $r) {
            if (isset($this->users[$r->user_id], $this->events[$r->event_id])) {
                $created = DB::table('reminder_log')->insertOrIgnore([
                    'user_id' => $this->users[$r->user_id], 'event_id' => $this->events[$r->event_id],
                    'kind' => $r->kind, 'sent_at' => $this->date($r->sent_at) ?? now(),
                ]);
                $this->count('rappels déjà envoyés', $created > 0);
            }
        }
    }

    /** Les dates de la version familiale sont en heure de Bruxelles ; Makealist les garde en UTC. */
    private function date(?string $value): ?string
    {
        return $value ? Carbon::parse($value, $this->timezone)->utc()->toDateTimeString() : null;
    }

    /**
     * Met à jour la ligne trouvée par $where, ou la crée (avec $onCreate en plus). Renvoie son id.
     *
     * @param  array<string, mixed>  $where
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $onCreate
     */
    private function upsert(string $what, string $table, array $where, array $values, array $onCreate = [], ?bool &$created = null): int
    {
        $id = DB::table($table)->where($where)->value('id');
        $created = ! $id;
        if ($id) {
            DB::table($table)->where('id', $id)->update($values);
        } else {
            $id = DB::table($table)->insertGetId($where + $values + $onCreate);
        }
        $this->count($what, $created);

        return $id;
    }

    private function count(string $what, bool $created): void
    {
        $this->report[$what][0] = ($this->report[$what][0] ?? 0) + 1;
        $this->report[$what][1] = ($this->report[$what][1] ?? 0) + ($created ? 1 : 0);
    }
}
