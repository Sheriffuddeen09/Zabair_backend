<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MobileRecharge extends Model
{
    protected $fillable = [
        'user_id',
        'account_id',
        'phone_number',
        'operator',
        'operator_name',
        'plan_id',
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