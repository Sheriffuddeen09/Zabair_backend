<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CardConsoleController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $account = $user->account;

        if (!$account) {
            return response()->json([
                'success' => false,
                'message' => 'No account was found for this user.',
            ], 404);
        }

        $card = $user->cards()->latest()->first();

        if (!$card) {
            return response()->json([
                'success' => true,

                'user' => [
                    'id' => $user->id,
                    'name' => $user->full_name ?? $user->name,
                    'mobile_number' => $user->mobile_number,
                ],

                'account' => [
                    'account_holder' => $user->full_name ?? $user->name,
                    'account_number' => $account->account_number,
                    'account_type' => $account->account_type,
                    'balance' => (string) $account->balance,
                    'currency' => $account->currency,
                ],

                'card' => null,
                'settings' => null,
            ]);
        }

        // CardControl is the single source of truth for card settings.
        $control = $card->controls()->firstOrCreate([], [
            'online_ecommerce' => true,
            'contactless_nfc' => true,
            'international_transactions' => false,
            'daily_pos_online_limit' => 100000,
            'daily_atm_limit' => 50000,
        ]);

        return response()->json([
            'success' => true,

            // AUTHENTICATED USER
            'user' => [
                'id' => $user->id,
                'name' => $user->full_name ?? $user->name,
                'mobile_number' => $user->mobile,
            ],

            // ACCOUNT
            'account' => [
                'account_holder' => $user->full_name ?? $user->name,
                'account_number' => $account->account_number,
                'account_type' => $account->account_type,
                'balance' => (string) $account->balance,
                'currency' => $account->currency,
            ],

            // CARD
            'card' => [
                'id' => $card->id,
                'first4' => $card->first4,
                'last4' => $card->last4,
                'cardholder_name' => $card->cardholder_name,

                'expiry_date' => sprintf(
                    '%02d/%02d',
                    (int) $card->expiry_month,
                    ((int) $card->expiry_year) % 100
                ),

                'brand' => $card->brand,
                'card_type' => $card->card_type,
                'status' => $card->status,
                'is_virtual' => (bool) $card->is_virtual,
            ],

            // CARD SETTINGS
            'settings' => [
                'card_active_status' => $card->status === 'active',
                'online_ecommerce' => (bool) $control->online_ecommerce,
                'contactless_nfc' => (bool) $control->contactless_nfc,
                'international_transactions' => (bool) $control->international_transactions,
                'daily_pos_online_limit' => (int) $control->daily_pos_online_limit,
                'daily_atm_limit' => (int) $control->daily_atm_limit,
            ],
        ]);
    }
}
