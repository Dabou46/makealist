<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un fil : question sur une envie (item_id, visible sous l'envie) ou message privé au propriétaire de la liste.
 * Le nom d'un auteur anonyme ne doit jamais sortir côté destinataire : passer par Visibility::askerNameFor().
 */
class Thread extends Model
{
    protected $fillable = ['gift_list_id', 'item_id', 'asker_id', 'anonymous', 'last_at'];

    protected $hidden = ['asker_id']; // jamais sérialisé tel quel

    protected function casts(): array
    {
        return ['anonymous' => 'boolean', 'last_at' => 'datetime'];
    }

    public function giftList(): BelongsTo
    {
        return $this->belongsTo(GiftList::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function asker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asker_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
