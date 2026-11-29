<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

/** Un groupe cloisonné de personnes qui se font des cadeaux (famille, amis, collègues…). */
class Circle extends Model
{
    use HasFactory;

    public const ROLE_ORGANIZER = 'organizer';
    public const ROLE_MEMBER = 'member';

    protected $fillable = ['name', 'kind', 'created_by'];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'circle_members')->withPivot('role', 'joined_at');
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_circles');
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    public function isOrganizer(User $user): bool
    {
        return $this->members()->whereKey($user->id)->wherePivot('role', self::ROLE_ORGANIZER)->exists();
    }

    public function hasPermission(User $user, string $permission): bool
    {
        return DB::table('circle_member_permissions')
            ->where(['circle_id' => $this->id, 'user_id' => $user->id, 'permission' => $permission])->exists();
    }

    public function revoke(User $user, string $permission): void
    {
        DB::table('circle_member_permissions')
            ->where(['circle_id' => $this->id, 'user_id' => $user->id, 'permission' => $permission])->delete();
    }

    public function addMember(User $user, string $role = self::ROLE_MEMBER): void
    {
        $this->members()->syncWithoutDetaching([$user->id => ['role' => $role, 'joined_at' => now()]]);
    }

    /** Accorde un droit particulier (see_reservations, see_ranking) à un membre, dans ce cercle seulement. */
    public function grant(User $user, string $permission, ?User $by = null): void
    {
        DB::table('circle_member_permissions')->insertOrIgnore([
            'circle_id' => $this->id,
            'user_id' => $user->id,
            'permission' => $permission,
            'granted_by' => $by?->id,
            'created_at' => now(),
        ]);
    }
}
