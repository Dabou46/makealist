<?php

namespace App\Domain;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Liens magiques à usage unique (connexion sans mot de passe, choix de David).
 * Seul le hachage du jeton est stocké. Le lien ouvre une page de confirmation, sans connecter directement :
 * les antivirus de messagerie visitent les liens et les consommeraient.
 */
class MagicLink
{
    public const MINUTES = 30;
    public const MAX_PER_HOUR = 5;

    /** Crée un lien et renvoie son URL absolue, ou null si trop de liens ont été demandés récemment. */
    public function create(User $user, int $minutes = self::MINUTES, ?string $redirectTo = null): ?string
    {
        $recent = DB::table('login_tokens')
            ->where('user_id', $user->id)
            ->where('created_at', '>', now()->subHour())
            ->count();
        if ($recent >= self::MAX_PER_HOUR) {
            return null;
        }
        $token = Str::random(48);
        DB::table('login_tokens')->insert([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'redirect_to' => $this->safePath($redirectTo),
            'expires_at' => now()->addMinutes($minutes),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return route('login.link', ['t' => $token]);
    }

    /** @return object{id:int,user_id:int,redirect_to:?string}|null */
    public function find(mixed $token): ?object
    {
        if (! is_string($token) || ! preg_match('/^[A-Za-z0-9]{48}$/', $token)) {
            return null;
        }

        return DB::table('login_tokens')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    /** Consomme le jeton (une seule fois) et renvoie la personne, ou null. */
    public function consume(mixed $token): ?array
    {
        $row = $this->find($token);
        if (! $row) {
            return null;
        }
        $claimed = DB::table('login_tokens')->where('id', $row->id)->whereNull('used_at')->update(['used_at' => now()]);
        $user = $claimed ? User::find($row->user_id) : null;

        return $user ? [$user, $row->redirect_to] : null;
    }

    /** N'accepte qu'un chemin interne (pas de redirection vers un autre site). */
    public function safePath(?string $path): ?string
    {
        return $path && preg_match('~^/(?!/)[A-Za-z0-9/_\-?=&%.]*$~', $path) ? $path : null;
    }
}
