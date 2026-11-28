<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** « Je le prends » (full) ou participation à un cadeau commun (part). Montants en euros. */
class Reservation extends Model
{
    use HasFactory;

    public const FULL = 'full';
    public const PART = 'part';

    protected $fillable = ['item_id', 'user_id', 'kind', 'amount', 'note', 'purchased_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'purchased_at' => 'datetime'];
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
