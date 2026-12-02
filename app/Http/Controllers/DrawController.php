<?php

namespace App\Http\Controllers;

use App\Domain\Draws;
use App\Domain\Refused;
use App\Models\Event;
use Illuminate\Http\Request;

/** Tirage au sort (Secret Santa, étoiles de Noël) : lancé par l'organisateur, découvert par chacun. */
class DrawController extends Controller
{
    public function __construct(private Draws $draws) {}

    public function draw(Request $request, Event $event)
    {
        $this->authorize('update', $event);
        abort_unless($event->usesDraw() && ! $event->isArchived(), 404);
        try {
            $n = $this->draws->draw($event);
        } catch (Refused $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('party', "Tirage fait entre {$n} participants. Chacun peut maintenant découvrir sa personne : même toi, tu ne sais pas qui a tiré qui.");
    }

    public function reveal(Request $request, Event $event)
    {
        $this->authorize('view', $event);
        $receiver = $this->draws->reveal($event, $request->user());
        abort_unless($receiver !== null, 404);

        return redirect()->route('events.show', $event)->with('party', $event->mode === Event::MODE_DRAW
            ? "Tu offres à {$receiver->name} ! Garde le secret."
            : "Ton étoile est {$receiver->name} ! Garde le secret.");
    }
}
