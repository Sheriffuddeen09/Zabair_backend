<?php

namespace App\Services;

use App\Models\Account;
use App\Models\User;

class AccountProvisioningService
{
    public function createFor(User $user, string $accountType = 'Savings Advantage'): Account
    {
        // Do not create a second account if registration logic runs again.
        $existing = Account::where('user_id', $user->id)->first();

        if ($existing) {
            return $existing;
        }

        do {
            $accountNumber = '20' . $this->randomDigits(10);
        } while (Account::where('account_number', $accountNumber)->exists());

        // Prototype-only identifiers, not usable payment credentials.
        $demoCardNumber = '9999' . $this->randomDigits(12);

        $demoCvv = str_pad(
            (string) random_int(0, 999),
            3,
            '0',
            STR_PAD_LEFT
        );

        return Account::create([
            'user_id' => $user->id,
            'account_number' => $accountNumber,
            'account_type' => $accountType,
            'balance' => 0.00,
            'currency' => 'NGN',
            'status' => 'active',
            'demo_card_number' => $demoCardNumber,
            'demo_cvv' => $demoCvv,
            'demo_card_expiry' => now()->addYears(4)->format('m/y'),
        ]);
    }

    private function randomDigits(int $length): string
    {
        $digits = '';

        for ($i = 0; $i < $length; $i++) {
            $digits .= (string) random_int(0, 9);
        }

        return $digits;
    }
}