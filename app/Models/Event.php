<?php

namespace App\Models;

use App\Domain\EventTypes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Une occasion (Noël, anniversaire, mariage…) ouverte à un ou plusieurs cercles.
 * Mode everyone : chaque membre des cercles invités peut faire sa liste.
 * Mode recipients : seules les personnes fêtées (event_recipients) ont une liste.
 * Modes draw et surprise, et ce que chaque type propose : voir App\Domain\EventTypes et docs/TYPES-DE-LISTE.md.
 */
class Event extends Model
{
    use HasFactory;

    public const MODE_EVERYONE = 'everyone';
    public const MODE_RECIPIENTS = 'recipients';
    /** Tirage au sort : chaque participant (event_recipients) ne voit que la liste de la personne tirée. */
    public const MODE_DRAW = 'draw';
    /** Cadeau commun : la personne fêtée (event_recipients) ne voit pas l'événement. */
    public const MODE_SURPRISE = 'surprise';

    /** Modules activés par défaut selon le type d'événement (chacun reste désactivable). */
    public const DEFAULT_MODULES = [
        'christmas' => ['advent', 'winter_theme', 'game'],
    ];

    protected $fillable = ['type', 'name', 'event_date', 'mode', 'budget', 'organizer_id', 'archived_at'];

    protected $hidden = ['guest_token'];

    protected function casts(): array
    {
        return ['event_date' => 'date', 'archived_at' => 'datetime', 'budget' => 'decimal:2'];
    }

    public function typeLabel(): string
    {
        return EventTypes::label($this->type);
    }

    /** Une fonction du type (quantités, cagnotte par article, invités…), voir EventTypes. */
    public function hasFeature(string $feature): bool
    {
        return EventTypes::has($this->type, $feature);
    }

    /** Cadeau commun : la personne fêtée ne doit rien en savoir, pas même l'existence de l'événement. */
    public function isSurpriseFor(User $user): bool
    {
        return $this->mode === self::MODE_SURPRISE && $this->organizer_id !== $user->id
            && $this->recipients()->whereKey($user->id)->exists();
    }

    public function draws(): HasMany
    {
        return $this->hasMany(Draw::class);
    }

    /** Tirage au sort en cours : Secret Santa, ou Noël avec le module « stars ». */
    public function usesDraw(): bool
    {
        return $this->mode === self::MODE_DRAW || ($this->hasFeature('stars') && $this->hasModule('stars'));
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function circles(): BelongsToMany
    {
        return $this->belongsToMany(Circle::class, 'event_circles');
    }

    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_recipients');
    }

    public function giftLists(): HasMany
    {
        return $this->hasMany(GiftList::class);
    }

    public function hasModule(string $module): bool
    {
        return DB::table('event_modules')
            ->where(['event_id' => $this->id, 'module' => $module, 'enabled' => true])
            ->exists();
    }

    /**
     * Décor de Noël (guirlande, logo au houx, couleurs sapin) : seulement pour un événement de type Noël.
     * Le module « winter_theme » est actif par défaut ; il n'est coupé que s'il a été désactivé explicitement
     * (un Noël importé de la version familiale, sans ligne dans event_modules, garde donc son décor).
     */
    public function usesChristmasTheme(): bool
    {
        return $this->type === 'christmas'
            && ! DB::table('event_modules')
                ->where(['event_id' => $this->id, 'module' => 'winter_theme', 'enabled' => false])
                ->exists();
    }

    /** Peut-on avoir une liste pour cet événement ? */
    public function acceptsListFrom(User $owner): bool
    {
        if ($this->mode !== self::MODE_EVERYONE) {
            return $this->recipients()->whereKey($owner->id)->exists();
        }

        return $this->circles()->whereHas('members', fn ($q) => $q->whereKey($owner->id))->exists();
    }
}
