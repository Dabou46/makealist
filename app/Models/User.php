<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Un compte, ou un profil enfant sans compte (is_managed) géré par ses parents.
 * Pas de mot de passe : la connexion se fait par lien magique.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = ['name', 'email', 'is_managed', 'notify_email'];

    protected $hidden = ['remember_token'];

    protected function casts(): array
    {
        return [
            'is_managed' => 'boolean',
            'notify_email' => 'boolean',
            'is_super_admin' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function circles(): BelongsToMany
    {
        return $this->belongsToMany(Circle::class, 'circle_members')->withPivot('role', 'joined_at');
    }

    /** Les adultes qui gèrent ce profil enfant. */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guardians', 'child_id', 'guardian_id');
    }

    /** Les profils enfants gérés par cette personne. */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guardians', 'guardian_id', 'child_id');
    }

    public function giftLists(): HasMany
    {
        return $this->hasMany(GiftList::class, 'owner_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function isGuardianOf(User|int $child): bool
    {
        $childId = $child instanceof User ? $child->id : $child;

        return $this->children()->whereKey($childId)->exists();
    }
}
