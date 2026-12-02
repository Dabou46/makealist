<?php

namespace App\Domain;

use App\Mail\EventReminderMail;
use App\Models\Event;
use App\Models\GiftList;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Rappels des événements datés, envoyés par la tâche quotidienne (une seule fois par événement et par sorte,
 * même si la tâche a sauté un jour). Délais par type : EventTypes (reminder_days).
 *   - J-30 : « ta liste est encore vide » à la personne fêtée, ou aux parents pour un enfant ;
 *   - J-reminder_days : « ça approche » aux proches qui peuvent voir au moins une liste publiée.
 */
class Reminders
{
    public const EMPTY_DAYS = 30;

    public function __construct(private Visibility $visibility) {}

    /** @return int le nombre d'e-mails mis en file */
    public function run(): int
    {
        $sent = 0;
        $events = Event::whereNull('archived_at')->whereNotNull('event_date')
            ->whereDate('event_date', '>=', now()->toDateString())
            ->whereDate('event_date', '<=', now()->addDays(self::EMPTY_DAYS)->toDateString())
            ->get()->filter(fn (Event $e) => EventTypes::reminderDays($e->type) !== null);

        foreach ($events as $event) {
            $days = (int) now()->startOfDay()->diffInDays($event->event_date, false);
            if ($days <= self::EMPTY_DAYS && $this->claim($event, 'empty')) {
                $sent += $this->emptyLists($event);
            }
            if ($days <= EventTypes::reminderDays($event->type) && $this->claim($event, 'approach')) {
                $sent += $this->approach($event);
            }
        }

        return $sent;
    }

    private function emptyLists(Event $event): int
    {
        $byManager = [];
        foreach ($event->recipients as $owner) {
            $list = GiftList::firstOrNew(['event_id' => $event->id, 'owner_id' => $owner->id]);
            if ($list->exists && $list->items()->where('is_secret', false)->exists()) {
                continue;
            }
            $managers = $owner->is_managed ? $owner->guardians : collect([$owner]);
            foreach ($managers as $m) {
                $byManager[$m->id][] = ['name' => $owner->is($m) ? 'Ma liste' : 'La liste de '.$owner->name,
                    'url' => route('lists.show', [$event->id, $owner->id])];
            }
        }

        return $this->send($event, 'empty', $byManager);
    }

    private function approach(Event $event): int
    {
        $lists = GiftList::where('event_id', $event->id)->where('status', GiftList::PUBLISHED)->with('owner')->get();
        $byReader = [];
        foreach ($this->readers($event) as $reader) {
            foreach ($lists as $list) {
                if ($reader->id !== $list->owner_id && ! $this->visibility->canManage($reader, $list) && $this->visibility->canView($reader, $list)) {
                    $byReader[$reader->id][] = ['name' => 'La liste de '.$list->owner->name, 'url' => route('lists.show', [$event->id, $list->owner_id])];
                }
            }
        }

        return $this->send($event, 'approach', $byReader);
    }

    /** @return Collection<int, User> les adultes des cercles invités */
    private function readers(Event $event): Collection
    {
        return User::whereIn('id', DB::table('circle_members')->whereIn('circle_id', $event->circles()->pluck('circles.id'))->select('user_id'))
            ->where('is_managed', false)->get();
    }

    private function send(Event $event, string $kind, array $byUser): int
    {
        $users = User::whereIn('id', array_keys($byUser))->whereNotNull('email')->where('notify_email', true)->get();
        foreach ($users as $user) {
            Mail::to($user->email)->queue(new EventReminderMail($event, $user, $kind, $byUser[$user->id]));
        }

        return $users->count();
    }

    /** Une seule fois par événement et par sorte de rappel. */
    private function claim(Event $event, string $kind): bool
    {
        return DB::table('event_reminders')->insertOrIgnore(['event_id' => $event->id, 'kind' => $kind, 'sent_at' => now()]) === 1;
    }
}
