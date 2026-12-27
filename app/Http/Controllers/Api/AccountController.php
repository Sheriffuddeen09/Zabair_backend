<?php

namespace App\Http\Controllers\Api;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        $account = $user->account;

        if (!$account) {
            return response()->json([
                'success' => false,
                'message' => 'No account was found.',
            ], 404);
        }

        $card = $user->cards()
            ->where('card_type', 'debit')
            ->first();

        return response()->json([
            'success' => true,

            'account' => [
                'id' => $account->id,
                'account_number' => $account->account_number,
                'account_type' => $account->account_type,
                'balance' => $account->balance,
                'currency' => $account->currency,
                'status' => $account->status,
            ],

            'card' => $card ? [
                'id' => $card->id,
                'cardholder_name' => $card->cardholder_name,
                'first4' => $card->first4,
                'last4' => $card->last4,
                'expiry_date' => sprintf(
                    '%02d/%02d',
                    (int) $card->expiry_month,
                    ((int) $card->expiry_year) % 100
                ),
                'card_type' => $card->card_type,
                'brand' => $card->brand,
                'status' => $card->status,
                'is_virtual' => (bool) $card->is_virtual,
            ] : null,
        ]);
    }

    

public function demoCredit(Request $request)
{
    if (
        !app()->environment('local') ||
        !config('app.demo_balance_enabled', false)
    ) {
        return response()->json([
            'success' => false,
            'message' => 'Demo balance adjustment is disabled.',
        ], 403);
    }

    $validated = $request->validate([
        'amount' => [
            'required',
            'integer',
            'in:5000,25000,100000,500000,10000000',
        ],
    ]);

    $user = $request->user();
    $account = $user->account;

    if (!$account) {
        return response()->json([
            'success' => false,
            'message' => 'Account not found.',
        ], 404);
    }

    // Update balance AND record Add Money history atomically.
    $account = DB::transaction(function () use (
        $account,
        $validated,
        $user
    ) {
        $lockedAccount = Account::whereKey($account->id)
            ->lockForUpdate()
            ->firstOrFail();

        $amount = (int) $validated['amount'];

        $lockedAccount->balance =
            (float) $lockedAccount->balance + $amount;

        $lockedAccount->save();

        // Save Add Money transaction history.
        DB::table('account_histories')->insert([
            'user_id' => $user->id,
            'account_id' => $lockedAccount->id,
            'type' => 'credit',
            'category' => 'add_money',
            'title' => 'Add Money',
            'description' => 'Money added to account',
            'amount' => $amount,
            'currency' => $lockedAccount->currency ?: 'INR',
            'reference' => 'ADD-' . strtoupper(Str::uuid()),
            'status' => 'success',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $lockedAccount->fresh();
    });

    $card = $user->cards()
        ->where('card_type', 'debit')
        ->first();

    return response()->json([
        'success' => true,
        'message' => 'Money added successfully.',

        'account' => [
            'id' => $account->id,
            'account_number' => $account->account_number,
            'account_type' => $account->account_type,
            'balance' => $account->balance,
            'currency' => $account->currency,
            'status' => $account->status,
        ],

        'card' => $card ? [
            'id' => $card->id,
            'cardholder_name' => $card->cardholder_name,
            'first4' => $card->first4,
            'last4' => $card->last4,
            'expiry_date' => sprintf(
                '%02d/%02d',
                (int) $card->expiry_month,
                ((int) $card->expiry_year) % 100
            ),
            'card_type' => $card->card_type,
            'brand' => $card->brand,
            'status' => $card->status,
            'is_virtual' => (bool) $card->is_virtual,
        ] : null,
    ]);
}


public function updateDemoBalance(Request $request)
{
    if (
        !app()->environment('local') ||
        !config('app.demo_balance_enabled', false)
    ) {
        return response()->json([
            'success' => false,
            'message' => 'Demo balance adjustment is disabled.',
        ], 403);
    }

    $validated = $request->validate([
        'balance' => [
            'required',
            'integer',
            'min:0',
            'max:10000000000',
        ],
    ]);

    $account = $request->user()->account;

    if (!$account) {
        return response()->json([
            'success' => false,
            'message' => 'Account not found.',
        ], 404);
    }

    $account = DB::transaction(function () use ($account, $validated) {
        $lockedAccount = Account::whereKey($account->id)
            ->lockForUpdate()
            ->firstOrFail();

        // Replace the existing balance.
        $lockedAccount->balance = $validated['balance'];

        $lockedAccount->save();

        return $lockedAccount->fresh();
    });

    return response()->json([
        'success' => true,
        'message' => 'Available balance updated successfully.',

        'account' => [
            'id' => $account->id,
            'account_number' => $account->account_number,
            'account_type' => $account->account_type,
            'balance' => $account->balance,
            'currency' => $account->currency,
            'status' => $account->status,
        ],
    ]);
}
}