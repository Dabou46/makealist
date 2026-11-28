<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * La liste d'une personne pour un événement (« List » est un mot réservé en PHP).
 * Elle naît en brouillon, invisible tant qu'elle n'est pas publiée, et reste modifiable ensuite.
 */
class GiftList extends Model
{
    use HasFactory;

    public const DRAFT = 'draft';
    public const PUBLISHED = 'published';
    public const HIDDEN = 'hidden'; // masquage temporaire, sans perte des réservations

    protected $fillable = ['event_id', 'owner_id', 'status', 'published_at', 'imported_from_list_id'];

    protected $attributes = ['status' => self::DRAFT];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'announced_at' => 'datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Toutes les envies, idées secrètes comprises : ne jamais l'exposer sans passer par Visibility. */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED;
    }

    public function publish(): void
    {
        $this->status = self::PUBLISHED;
        $this->published_at ??= now();
        $this->save();
    }
}
