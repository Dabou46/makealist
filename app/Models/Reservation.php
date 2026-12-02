<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * « Je le prends » (full, éventuellement plusieurs exemplaires) ou participation à un cadeau commun (part).
 * Sans user_id : réservation d'un invité sans compte (guest_name, lien personnel guest_token_hash).
 * Montants en euros ; paid_at = part déclarée versée (aucun paiement ne passe par le site).
 */
class Reservation extends Model
{
    use HasFactory;

    public const FULL = 'full';
    public const PART = 'part';

    protected $fillable = ['item_id', 'user_id', 'kind', 'quantity', 'amount', 'note', 'purchased_at', 'paid_at',
        'guest_name', 'guest_email', 'guest_token_hash'];

    protected $hidden = ['guest_email', 'guest_token_hash'];

    protected $attributes = ['quantity' => 1];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'quantity' => 'integer', 'purchased_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
