<?php

namespace App\Domain;

use App\Mail\InvitationMail;
use App\Models\Circle;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Invitations dans un cercle. On n'ajoute jamais quelqu'un à un cercle sans son accord : la personne devient
 * membre en ouvrant le lien de son invitation, qui la connecte aussi (pas de compte à créer, pas de mot de passe).
 */
class Invitations
{
    public const DAYS = 14;

    /**
     * Crée ou renouvelle l'invitation de cette adresse et l'envoie. Renvoie le lien, que l'organisateur
     * peut aussi transmettre lui-même si l'e-mail n'arrive pas.
     */
    public function send(Circle $circle, string $name, string $email, User $by): string
    {
        $email = mb_strtolower(trim($email));
        $token = Str::random(48);
        DB::table('invitations')->updateOrInsert(
            ['circle_id' => $circle->id, 'email' => $email, 'accepted_at' => null],
            [
                'name' => $name,
                'token_hash' => hash('sha256', $token),
                'sent_by' => $by->id,
                'sent_at' => now(),
                'expires_at' => now()->addDays(self::DAYS),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
        $link = route('invitations.show', ['token' => $token]);
        Mail::to($email)->queue(new InvitationMail($circle, $name, $by, $link));

        return $link;
    }

    public function find(string $token): ?object
    {
        if (! preg_match('/^[A-Za-z0-9]{48}$/', $token)) {
            return null;
        }

        return DB::table('invitations')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Accepte l'invitation : crée le compte s'il n'existe pas, ajoute la personne au cercle et la connecte.
     * Si quelqu'un d'autre est déjà connecté sur cet appareil, c'est le compte de l'adresse invitée qui l'emporte.
     */
    public function accept(string $token): ?Circle
    {
        $invitation = $this->find($token);
        if (! $invitation) {
            return null;
        }

        return DB::transaction(function () use ($invitation) {
            $claimed = DB::table('invitations')->where('id', $invitation->id)->whereNull('accepted_at')
                ->update(['accepted_at' => now()]);
            if (! $claimed) {
                return null;
            }
            $user = User::firstOrCreate(
                ['email' => $invitation->email],
                ['name' => $invitation->name ?: Str::before($invitation->email, '@')]
            );
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
            DB::table('invitations')->where('id', $invitation->id)->update(['user_id' => $user->id]);

            $circle = Circle::findOrFail($invitation->circle_id);
            $circle->addMember($user);
            Auth::login($user);
            $user->forceFill(['last_login_at' => now()])->save();

            return $circle;
        });
    }
}
