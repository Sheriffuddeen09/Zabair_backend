<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MobileRecharge extends Model
{
    use HasFactory;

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


    // User who made the recharge.
    public function user()
    {
        return $this->belongsTo(User::class);
    }


    // Bank account used for the recharge.
    public function account()
    {
        return $this->belongsTo(Account::class);
    }
}
