<?php

namespace App\Http\Controllers;

use App\Domain\Draws;
use App\Domain\EventPeople;
use App\Domain\EventTypes;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Événements : un Noël, un anniversaire… ouvert à un ou plusieurs cercles. */
class EventController extends Controller
{
    public function create(Request $request)
    {
        $type = EventTypes::exists($request->query('type')) ? $request->query('type') : null;
        $default = $type ? (EventTypes::get($type)['default_date'] ?? null) : null;

        return view('events.form', $this->formData($request, new Event([
            'type' => $type,
            // Saint-Nicolas : le 6 décembre qui vient.
            'event_date' => $default ? $this->nextOccurrence($default) : null,
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $event = Event::create($data['event'] + ['organizer_id' => $request->user()->id]);
        $this->syncRelations($event, $data);

        return redirect()->route('events.show', $event)->with('ok', 'Événement créé. Chacun peut maintenant préparer sa liste.');
    }

    public function show(Request $request, Event $event, EventPeople $people, Draws $draws)
    {
        $this->authorize('view', $event);
        $me = $request->user();
        $all = $people->for($me, $event);
        $isRecipient = $event->recipients()->whereKey($me->id)->exists();

        return view('events.show', [
            'event' => $event,
            'circles' => $event->circles()->orderBy('name')->get(),
            'mine' => $all->first(fn ($p) => $p->user->is($me)),
            'kids' => $all->filter(fn ($p) => $p->manage && $p->user->is_managed)->values(),
            'others' => $all->reject(fn ($p) => $p->user->is($me) || ($p->manage && $p->user->is_managed))->values(),
            'canEdit' => $me->can('update', $event),
            'ready' => $all->filter(fn ($p) => $p->published && $p->count > 0)->count(),
            'total' => $all->count(),
            // Tirage : seulement ce que ce lecteur a le droit de savoir (sa propre paire ; l'état global pour l'organisateur).
            'draw' => $event->usesDraw() ? (object) [
                'mine' => $draws->myDraw($event, $me),
                'drawn' => $draws->isDrawn($event),
                'canRedraw' => $draws->canRedraw($event),
                'status' => $draws->status($event),
                'participants' => $draws->participants($event)->count(),
            ] : null,
            // Lien des invités sans compte : l'organisateur et les personnes fêtées le gèrent.
            'guestLink' => $event->hasFeature('guests') && ($me->can('update', $event) || $isRecipient)
                ? ($event->guest_token ? route('guests.show', $event->guest_token) : '') : null,
        ]);
    }

    public function edit(Request $request, Event $event)
    {
        $this->authorize('update', $event);

        return view('events.form', $this->formData($request, $event));
    }

    public function update(Request $request, Event $event)
    {
        $this->authorize('update', $event);
        $data = $this->validated($request, $event);
        $event->update($data['event']);
        $this->syncRelations($event, $data);

        return redirect()->route('events.show', $event)->with('ok', 'Événement modifié.');
    }

    /** Archiver : les listes restent consultables mais ne sont plus modifiables. */
    public function archive(Request $request, Event $event)
    {
        $this->authorize('update', $event);
        $event->update(['archived_at' => $event->archived_at ? null : now()]);

        return back()->with('ok', $event->archived_at ? 'Événement archivé : les listes restent consultables.' : 'Événement rouvert.');
    }

    private function formData(Request $request, Event $event): array
    {
        $me = $request->user();
        $circles = $me->circles()->orderBy('name')->get();
        $people = User::whereIn('id', DB::table('circle_members')->whereIn('circle_id', $circles->pluck('id'))->select('user_id'))
            ->orderBy('name')->get();

        return [
            'event' => $event,
            'types' => EventTypes::labels(),
            'typeInfo' => EventTypes::forForm(),
            'children' => $people->where('is_managed', true)->pluck('id')->all(),
            'stars' => $event->exists && $event->hasModule('stars'),
            'circles' => $circles,
            'people' => $people,
            'selectedCircles' => $event->exists ? $event->circles()->pluck('circles.id')->all() : $circles->pluck('id')->take(1)->all(),
            'selectedRecipients' => $event->exists ? $event->recipients()->pluck('users.id')->all() : [],
        ];
    }

    private function validated(Request $request, ?Event $event = null): array
    {
        $me = $request->user();
        $myCircleIds = $me->circles()->pluck('circles.id')->all();
        $type = EventTypes::exists($request->input('type')) ? $request->input('type') : 'birthday';
        $request->merge(['budget' => $request->filled('budget') ? (parse_price($request->input('budget')) ?? 'invalide') : null]);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(EventTypes::ALL))],
            'name' => ['required', 'string', 'max:120'],
            'event_date' => ['nullable', 'date', Rule::requiredIf(fn () => EventTypes::dateRule($type) === 'required')],
            'budget' => ['nullable', 'numeric', 'min:1', 'max:10000'],
            'circles' => ['required', 'array', 'min:1'],
            'circles.*' => ['integer', Rule::in($myCircleIds)],
            'recipients' => ['array'],
            'recipients.*' => ['integer'],
        ], [
            'name.*' => "Donne un nom à l'événement.",
            'event_date.*' => "Indique la date de l'événement.",
            'circles.*' => 'Choisis au moins un de tes cercles.',
            'budget.*' => 'Le budget doit être un montant en euros (ex. 20).',
        ]);
        $mode = EventTypes::mode($type);
        $recipients = $type === 'permanent' ? [$me->id] : array_map('intval', $data['recipients'] ?? []);
        // Les personnes fêtées doivent faire partie des cercles invités.
        $allowed = DB::table('circle_members')->whereIn('circle_id', $data['circles'])->pluck('user_id')->all();
        $recipients = array_values(array_intersect($recipients, array_merge($allowed, [$me->id])));
        $error = match (true) {
            $mode === Event::MODE_DRAW && count($recipients) < 3 => 'Choisis au moins trois participants pour le tirage au sort.',
            $mode === Event::MODE_SURPRISE && in_array($me->id, $recipients, true) => 'Tu ne peux pas organiser un cadeau commun pour toi-même : la surprise serait gâchée.',
            $mode === Event::MODE_SURPRISE && count($recipients) !== 1 => 'Choisis la personne à qui vous offrez le cadeau.',
            $mode !== Event::MODE_EVERYONE && ! $recipients => 'Choisis la ou les personnes fêtées.',
            default => null,
        };
        if ($error) {
            back()->withInput()->withErrors(['recipients' => $error])->throwResponse();
        }
        // Une fois le tirage fait, la liste des participants ne bouge plus (sinon le tirage serait faux).
        if ($event && $mode === Event::MODE_DRAW && $event->draws()->exists()) {
            $recipients = $event->recipients()->pluck('users.id')->all();
        }

        return [
            'event' => [
                'type' => $type,
                'name' => trim($data['name']),
                'event_date' => EventTypes::dateRule($type) === 'none' ? null : ($data['event_date'] ?? null),
                'mode' => $mode,
                'budget' => EventTypes::has($type, 'budget') ? ($data['budget'] ?? null) : null,
            ],
            'circles' => array_map('intval', $data['circles']),
            'recipients' => $mode === Event::MODE_EVERYONE ? [] : $recipients,
            'stars' => EventTypes::has($type, 'stars') && $request->boolean('stars'),
        ];
    }

    private function syncRelations(Event $event, array $data): void
    {
        $event->circles()->sync($data['circles']);
        $event->recipients()->sync($data['recipients']);
        if ($event->wasRecentlyCreated) {
            foreach (Event::DEFAULT_MODULES[$event->type] ?? [] as $module) {
                DB::table('event_modules')->insertOrIgnore([
                    'event_id' => $event->id, 'module' => $module, 'enabled' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        // Noël : le tirage des étoiles est une option, qu'on ne retire plus une fois le tirage fait.
        if ($event->hasFeature('stars') && ! $event->draws()->exists()) {
            DB::table('event_modules')->updateOrInsert(
                ['event_id' => $event->id, 'module' => 'stars'],
                ['enabled' => $data['stars'], 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    /** « 12-06 » → la prochaine date du 6 décembre. */
    private function nextOccurrence(string $monthDay): string
    {
        $date = \Illuminate\Support\Carbon::parse(now()->format('Y').'-'.$monthDay)->startOfDay();
        if ($date->isPast() && ! $date->isToday()) {
            $date->addYear();
        }

        return $date->format('Y-m-d');
    }
}
