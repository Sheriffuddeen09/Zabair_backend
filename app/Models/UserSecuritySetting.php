<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSecuritySetting extends Model
{
    protected $fillable = [
        'user_id',
        'biometric_enabled',
        'sms_alerts',
        'monthly_statements',
        'promotions',
    ];

    protected function casts(): array
    {
        return [
            'biometric_enabled' => 'boolean',
            'sms_alerts' => 'boolean',
            'monthly_statements' => 'boolean',
            'promotions' => 'boolean',
        ];
    }
}