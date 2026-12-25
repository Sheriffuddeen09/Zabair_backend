<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'account_id',
        'beneficiary_id',
        'reference',
        'amount',
        'fee',
        'currency',
        'transfer_mode',
        'status',
        'beneficiary_name',
        'beneficiary_account_number',
        'beneficiary_ifsc',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fee' => 'decimal:2',
    ];

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Beneficiary::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}