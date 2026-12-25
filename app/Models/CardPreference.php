<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardPreference extends Model
{
    protected $fillable = [
        'card_id',
        'online_ecommerce',
        'contactless_nfc',
        'international_transactions',
    ];

    protected function casts(): array
    {
        return [
            'online_ecommerce' => 'boolean',
            'contactless_nfc' => 'boolean',
            'international_transactions' => 'boolean',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
