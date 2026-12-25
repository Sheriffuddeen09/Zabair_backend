<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'mobile',
        'date_of_birth',
        'account_type',
        'reference_number',
        'password',
        'pan_number',
        'kyc_status',
        'home_branch',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'transaction_mpin',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'date_of_birth' => 'date',
            'password' => 'hashed',
        ];
    }

    public function securitySettings()
    {
        return $this->hasOne(
            \App\Models\UserSecuritySetting::class
        );
    }

    public function account()
{
    return $this->hasOne(\App\Models\Account::class);
}

public function cards()
{
    return $this->hasMany(\App\Models\Card::class);
}

public function beneficiaries()
{
    return $this->hasMany(Beneficiary::class);
}

public function transferTransactions()
{
    return $this->hasMany(TransferTransaction::class);
}
}
