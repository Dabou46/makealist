<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Une envie, ou une idée secrète (is_secret) ajoutée par quelqu'un d'autre que le propriétaire. */
class Item extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'gift_list_id', 'created_by', 'title', 'description', 'price', 'url', 'shop',
        'image_url', 'priority', 'quantity', 'group_only', 'is_secret', 'group_closed',
    ];

    protected $attributes = ['quantity' => 1, 'group_only' => false];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'quantity' => 'integer', 'is_secret' => 'boolean', 'group_only' => 'boolean', 'group_closed' => 'boolean'];
    }

    public function giftList(): BelongsTo
    {
        return $this->belongsTo(GiftList::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
