<?php

namespace App\Http\Controllers;

use App\Domain\Invitations;
use App\Domain\Visibility;
use App\Models\Circle;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Cercles : création, membres (rangés par état, comme dans la version familiale), invitations, enfants, droits. */
class CircleController extends Controller
{
    public const KINDS = ['family' => 'Famille', 'friends' => 'Amis', 'colleagues' => 'Collègues', 'other' => 'Autre'];

    public function index(Request $request)
    {
        return view('circles.index', [
            'circles' => $request->user()->circles()->withCount('members')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('circles.create', ['kinds' => self::KINDS]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'kind' => ['required', 'in:'.implode(',', array_keys(self::KINDS))],
        ], ['name.*' => 'Donne un nom au cercle.']);
        $circle = Circle::create($data + ['created_by' => $request->user()->id]);
        $circle->addMember($request->user(), Circle::ROLE_ORGANIZER);

        return redirect()->route('circles.show', $circle)
            ->with('ok', 'Cercle créé ! Invite maintenant les personnes qui en font partie.');
    }

    public function show(Request $request, Circle $circle)
    {
        $this->authorize('view', $circle);
        $me = $request->user();
        $members = $circle->members()->with('guardians:id,name')->orderBy('name')->get();
        $pending = DB::table('invitations')->where('circle_id', $circle->id)->whereNull('accepted_at')
            ->orderByDesc('sent_at')->get();
        $rights = DB::table('circle_member_permissions')->where('circle_id', $circle->id)
            ->where('permission', Visibility::SEE_RESERVATIONS)->pluck('user_id')->all();

        return view('circles.show', [
            'circle' => $circle,
            'adults' => $members->where('is_managed', false)->values(),
            'children' => $members->where('is_managed', true)->values(),
            'pending' => $pending,
            'rights' => $rights,
            'isOrganizer' => $circle->isOrganizer($me),
            'myChildren' => $me->children()->pluck('users.id')->all(),
            'events' => $circle->events()->whereNull('archived_at')->orderBy('event_date')->get(),
        ]);
    }

    public function update(Request $request, Circle $circle)
    {
        $this->authorize('manage', $circle);
        $circle->update($request->validate(['name' => ['required', 'string', 'max:80']]));

        return back()->with('ok', 'Cercle renommé.');
    }

    public function invite(Request $request, Circle $circle, Invitations $invitations)
    {
        $this->authorize('manage', $circle);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190'],
        ], ['name.*' => 'Indique le prénom de la personne.', 'email.*' => 'Indique une adresse e-mail valable.']);
        $existing = User::where('email', mb_strtolower($data['email']))->first();
        if ($existing && $circle->hasMember($existing)) {
            return back()->with('err', "{$existing->name} fait déjà partie du cercle.");
        }
        $link = $invitations->send($circle, trim($data['name']), $data['email'], $request->user());

        return back()->with('ok', "Invitation envoyée à {$data['name']}. Si l'e-mail n'arrive pas, tu peux lui transmettre ce lien toi-même :")
            ->with('link', $link);
    }

    public function cancelInvitation(Request $request, Circle $circle, int $invitation)
    {
        $this->authorize('manage', $circle);
        DB::table('invitations')->where('id', $invitation)->where('circle_id', $circle->id)->whereNull('accepted_at')->delete();

        return back()->with('ok', 'Invitation annulée : le lien ne fonctionne plus.');
    }

    /** Un profil enfant, sans compte ni adresse : sa liste est gérée par la personne qui l'ajoute. */
    public function addChild(Request $request, Circle $circle)
    {
        $this->authorize('view', $circle);
        $data = $request->validate(['name' => ['required', 'string', 'max:80']], ['name.*' => "Indique le prénom de l'enfant."]);
        $child = User::create(['name' => trim($data['name']), 'is_managed' => true]);
        $child->guardians()->attach($request->user()->id);
        $circle->addMember($child);

        return back()->with('ok', "{$child->name} est ajouté au cercle. Tu peux maintenant remplir et publier sa liste.");
    }

    /** Ajoute un enfant qu'on gère déjà (dans un autre cercle) à ce cercle. */
    public function attachChild(Request $request, Circle $circle)
    {
        $this->authorize('view', $circle);
        $child = $request->user()->children()->findOrFail($request->integer('child_id'));
        $circle->addMember($child);

        return back()->with('ok', "{$child->name} fait maintenant partie du cercle.");
    }

    /** Un parent ajoute un autre adulte du cercle comme co-parent de son enfant. */
    public function addGuardian(Request $request, Circle $circle, User $child)
    {
        $this->authorize('view', $circle);
        abort_unless($child->is_managed && $request->user()->isGuardianOf($child), 403);
        $guardian = $circle->members()->where('is_managed', false)->findOrFail($request->integer('guardian_id'));
        $child->guardians()->syncWithoutDetaching([$guardian->id]);

        return back()->with('ok', "{$guardian->name} gère maintenant aussi la liste de {$child->name}.");
    }

    public function toggleOrganizer(Request $request, Circle $circle, User $member)
    {
        $this->authorize('manage', $circle);
        abort_if($member->is_managed || ! $circle->hasMember($member), 404);
        $isOrganizer = $circle->isOrganizer($member);
        if ($isOrganizer && $circle->members()->wherePivot('role', Circle::ROLE_ORGANIZER)->count() === 1) {
            return back()->with('err', 'Le cercle doit garder au moins un organisateur.');
        }
        $circle->members()->updateExistingPivot($member->id, ['role' => $isOrganizer ? Circle::ROLE_MEMBER : Circle::ROLE_ORGANIZER]);

        return back()->with('ok', $isOrganizer ? "{$member->name} n'est plus organisateur." : "{$member->name} est maintenant organisateur.");
    }

    /** « Qui offre quoi » : un droit accordé membre par membre, jamais implicite, jamais sur ses propres listes. */
    public function toggleReservationsRight(Request $request, Circle $circle, User $member)
    {
        $this->authorize('manage', $circle);
        abort_if($member->is_managed || ! $circle->hasMember($member), 404);
        if ($circle->hasPermission($member, Visibility::SEE_RESERVATIONS)) {
            $circle->revoke($member, Visibility::SEE_RESERVATIONS);

            return back()->with('ok', "{$member->name} ne voit plus qui offre quoi.");
        }
        $circle->grant($member, Visibility::SEE_RESERVATIONS, $request->user());

        return back()->with('ok', "{$member->name} voit maintenant qui offre quoi dans ce cercle (jamais sur ses propres listes).");
    }

    public function removeMember(Request $request, Circle $circle, User $member)
    {
        $me = $request->user();
        // Un organisateur retire n'importe qui ; chacun peut quitter le cercle ou en retirer son enfant.
        abort_unless($circle->isOrganizer($me) || $member->is($me) || $me->isGuardianOf($member), 403);
        if ($circle->isOrganizer($member) && $circle->members()->wherePivot('role', Circle::ROLE_ORGANIZER)->count() === 1) {
            return back()->with('err', "Nomme d'abord un autre organisateur.");
        }
        $circle->members()->detach($member->id);
        $circle->revoke($member, Visibility::SEE_RESERVATIONS);

        return $member->is($me)
            ? redirect('/')->with('ok', "Tu as quitté « {$circle->name} ».")
            : back()->with('ok', "{$member->name} ne fait plus partie du cercle.");
    }
}
