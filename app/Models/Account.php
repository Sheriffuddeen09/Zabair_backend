<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Account extends Model
{
    protected $fillable = [
        'user_id',
        'customer_id',
        'account_number',
        'account_type',
        'balance',
        'currency',
        'status',
        'demo_card_number',
        'demo_cvv',
        'demo_card_expiry',
        'ifsc_code',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}