<?php

namespace App\Http\Controllers;

use App\Domain\Invitations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvitationController extends Controller
{
    public function __construct(private Invitations $invitations) {}

    /** Page de confirmation (les antivirus de messagerie visitent les liens : rien ne se passe sans clic). */
    public function show(string $token)
    {
        $invitation = $this->invitations->find($token);
        $circle = $invitation ? DB::table('circles')->find($invitation->circle_id) : null;
        $by = $invitation ? DB::table('users')->find($invitation->sent_by) : null;

        return response()->view('invitations.show', compact('invitation', 'circle', 'by', 'token'), $invitation ? 200 : 410);
    }

    public function accept(Request $request, string $token)
    {
        $circle = $this->invitations->accept($token);
        if (! $circle) {
            return response()->view('invitations.show', ['invitation' => null, 'token' => $token], 410);
        }
        $request->session()->regenerate();

        return redirect()->route('circles.show', $circle)->with('party', "Bienvenue dans « {$circle->name} » !");
    }
}
