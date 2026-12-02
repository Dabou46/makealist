<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une paire du tirage au sort : giver offre à receiver. Ne jamais l'exposer sans passer par App\Domain\Draws. */
class Draw extends Model
{
    protected $fillable = ['event_id', 'giver_id', 'receiver_id', 'revealed_at'];

    protected function casts(): array
    {
        return ['revealed_at' => 'datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
}
