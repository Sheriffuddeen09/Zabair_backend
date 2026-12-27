<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpiPayment extends Model
{
    protected $fillable = [
        'user_id',
        'account_id',
        'recipient',
        'amount',
        'currency',
        'reference',
        'message',
        'payment_mode',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }
}
