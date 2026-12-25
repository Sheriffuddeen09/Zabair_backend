<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Card extends Model
{
    protected $fillable = [
        'user_id',
        'provider_card_id',
        'cardholder_name',
        'card_number',
        'last4',
        'first4',
        'expiry_month',
        'expiry_year',
        'card_type',
        'brand',
        'status',
        'is_virtual',
        'demo_cvv',
    ];

    protected $casts = [
        'card_number' => 'encrypted',
        'is_virtual' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function preferences()
    {
        return $this->hasOne(CardPreference::class);
    }

    public function controls()
    {
        return $this->hasOne(CardControl::class);
    }
}
