<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillPayment extends Model
{
    protected $fillable = [
        'user_id',
        'account_id',
        'biller_id',
        'biller_name',
        'consumer_number',
        'amount',
        'currency',
        'reference',
        'payment_mode',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];
}