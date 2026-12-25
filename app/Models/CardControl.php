<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardControl extends Model
{
    protected $fillable = [
        'card_id',
        'online_ecommerce',
        'contactless_nfc',
        'international_transactions',
        'daily_pos_online_limit',
        'daily_atm_limit',
    ];

    protected function casts(): array
    {
        return [
            'online_ecommerce' => 'boolean',
            'contactless_nfc' => 'boolean',
            'international_transactions' => 'boolean',
            'daily_pos_online_limit' => 'integer',
            'daily_atm_limit' => 'integer',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
