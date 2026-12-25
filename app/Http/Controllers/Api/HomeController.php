<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $account = $user->account;

        if (!$account) {
            return response()->json([
                'success' => false,
                'message' => 'Your account has not been created yet.',
            ], 404);
        }

        // Fetch the Platinum Debit Card.
        $platinumCard = $user->cards()
            ->where('card_type', 'debit')
            ->first();

        return response()->json([
            'success' => true,

            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name
                    ?? $user->name
                    ?? 'Customer',
            ],

            'account' => [
                'id' => $account->id,
                'account_number' => $account->account_number,
                'account_type' => $account->account_type,
                'balance' => $account->balance,
                'currency' => $account->currency,
                'status' => $account->status,
            ],

            'card' => $platinumCard ? [
                'id' => $platinumCard->id,
                'cardholder_name' => $platinumCard->cardholder_name,

                // Show only the first and last four digits.
                'first4' => $platinumCard->first4,
                'last4' => $platinumCard->last4,

                'expiry_date' => sprintf(
                    '%02d/%02d',
                    (int) $platinumCard->expiry_month,
                    ((int) $platinumCard->expiry_year) % 100
                ),

                'card_type' => $platinumCard->card_type,
                'brand' => $platinumCard->brand,
                'status' => $platinumCard->status,
                'is_virtual' => (bool) $platinumCard->is_virtual,
            ] : null,

            'transactions' => [],
        ]);
    }
}