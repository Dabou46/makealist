<?php

namespace App\Http\Controllers;

use App\Domain\EventPeople;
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
        return view('events.form', $this->formData($request, new Event([
            'type' => array_key_exists((string) $request->query('type'), Event::TYPES) ? $request->query('type') : null,
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $event = Event::create($data['event'] + ['organizer_id' => $request->user()->id]);
        $this->syncRelations($event, $data);

        return redirect()->route('events.show', $event)->with('ok', 'Événement créé. Chacun peut maintenant préparer sa liste.');
    }

    public function show(Request $request, Event $event, EventPeople $people)
    {
        $this->authorize('view', $event);
        $me = $request->user();
        $all = $people->for($me, $event);

        return view('events.show', [
            'event' => $event,
            'circles' => $event->circles()->orderBy('name')->get(),
            'mine' => $all->first(fn ($p) => $p->user->is($me)),
            'kids' => $all->filter(fn ($p) => $p->manage && $p->user->is_managed)->values(),
            'others' => $all->reject(fn ($p) => $p->user->is($me) || ($p->manage && $p->user->is_managed))->values(),
            'canEdit' => $me->can('update', $event),
            'ready' => $all->filter(fn ($p) => $p->published && $p->count > 0)->count(),
            'total' => $all->count(),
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
            'types' => Event::TYPES,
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
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Event::TYPES))],
            'name' => ['required', 'string', 'max:120'],
            'event_date' => ['nullable', 'date', Rule::requiredIf(fn () => $request->input('type') !== 'permanent')],
            'circles' => ['required', 'array', 'min:1'],
            'circles.*' => ['integer', Rule::in($myCircleIds)],
            'recipients' => ['array'],
            'recipients.*' => ['integer'],
        ], [
            'name.*' => "Donne un nom à l'événement.",
            'event_date.*' => "Indique la date de l'événement.",
            'circles.*' => 'Choisis au moins un de tes cercles.',
        ]);
        $mode = $data['type'] === 'christmas' ? Event::MODE_EVERYONE : Event::MODE_RECIPIENTS;
        $recipients = $data['type'] === 'permanent' ? [$me->id] : array_map('intval', $data['recipients'] ?? []);
        // Les personnes fêtées doivent faire partie des cercles invités.
        $allowed = DB::table('circle_members')->whereIn('circle_id', $data['circles'])->pluck('user_id')->all();
        $recipients = array_values(array_intersect($recipients, array_merge($allowed, [$me->id])));
        if ($mode === Event::MODE_RECIPIENTS && ! $recipients) {
            back()->withInput()->withErrors(['recipients' => 'Choisis la ou les personnes fêtées.'])->throwResponse();
        }

        return [
            'event' => [
                'type' => $data['type'],
                'name' => trim($data['name']),
                'event_date' => $data['type'] === 'permanent' ? null : $data['event_date'],
                'mode' => $mode,
            ],
            'circles' => array_map('intval', $data['circles']),
            'recipients' => $mode === Event::MODE_RECIPIENTS ? $recipients : [],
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
    }
}
