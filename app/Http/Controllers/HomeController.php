<?php

namespace App\Http\Controllers;

use App\Domain\Visibility;
use App\Models\Event;
use App\Models\GiftList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __invoke(Request $request, Visibility $visibility)
    {
        $me = $request->user();
        if (! $me) {
            return view('welcome');
        }
        $circleIds = $me->circles()->pluck('circles.id');
        // Un cadeau commun n'apparaît jamais chez la personne à qui il est destiné.
        $events = Event::query()
            ->where(fn ($q) => $q
                ->whereIn('id', DB::table('event_circles')->whereIn('circle_id', $circleIds)->select('event_id'))
                ->orWhereIn('id', DB::table('event_recipients')->where('user_id', $me->id)->select('event_id'))
                ->orWhere('organizer_id', $me->id))
            ->whereNull('archived_at')
            ->get()
            ->reject(fn (Event $e) => $e->isSurpriseFor($me))
            ->sortBy(fn (Event $e) => $e->event_date?->timestamp ?? PHP_INT_MAX)
            ->values();
        $myLists = GiftList::where('owner_id', $me->id)->whereIn('event_id', $events->pluck('id'))->get()->keyBy('event_id');

        return view('home', [
            'me' => $me,
            'events' => $events->map(fn (Event $e) => (object) [
                'event' => $e,
                'list' => $myLists->get($e->id),
                'count' => ($l = $myLists->get($e->id)) ? $visibility->visibleItems($me, $l)->count() : 0,
                'canHaveList' => $e->acceptsListFrom($me),
            ]),
            'circles' => $me->circles()->withCount('members')->orderBy('name')->get(),
            'notifications' => $me->unreadNotifications()->latest()->take(10)->get(),
            'archivedCount' => Event::whereIn('id', DB::table('event_circles')->whereIn('circle_id', $circleIds)->select('event_id'))
                ->whereNotNull('archived_at')->count(),
        ]);
    }

    public function readNotifications(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    public function preferences(Request $request)
    {
        $request->user()->update(['notify_email' => $request->boolean('notify_email')]);

        return back()->with('ok', 'Préférence enregistrée.');
    }
}
