<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Beneficiary;
use App\Models\TransferTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DirectBankTransferController extends Controller
{
    /**
     * Submit a bank transfer without MPIN.
     */
    public function transfer(Request $request)
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer'],
            'beneficiary_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'transfer_mode' => ['required', 'in:IMPS,NEFT,RTGS'],
            'description' => ['nullable', 'string', 'max:150'],
        ]);

        $user = $request->user();

        $result = DB::transaction(function () use (
            $user,
            $validated
        ) {
            // Find and lock the authenticated user's debit account.
            $account = Account::where('id', $validated['account_id'])
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$account) {
                throw ValidationException::withMessages([
                    'account_id' => ['Your debit account could not be found.'],
                ]);
            }

            if ($account->status !== 'active') {
                throw ValidationException::withMessages([
                    'account' => ['Your bank account is not active.'],
                ]);
            }

            // Only allow beneficiaries belonging to this user.
            $beneficiary = Beneficiary::where('id', $validated['beneficiary_id'])
                ->where('user_id', $user->id)
                ->first();

            if (!$beneficiary) {
                throw ValidationException::withMessages([
                    'beneficiary_id' => ['The selected beneficiary was not found.'],
                ]);
            }

            $amount = round((float) $validated['amount'], 2);

            $fee = 0;
            $total = $amount + $fee;

            if ((float) $account->balance < $total) {
                throw ValidationException::withMessages([
                    'amount' => ['Insufficient account balance.'],
                ]);
            }

            // Generate transaction reference.
            $reference = $validated['transfer_mode']
                . '/'
                . strtoupper(Str::random(12));

            // Debit account.
            $account->balance = round(
                (float) $account->balance - $total,
                2
            );

            $account->save();

            // Create transfer transaction.
            $transaction = TransferTransaction::create([
                'user_id' => $user->id,
                'account_id' => $account->id,
                'beneficiary_id' => $beneficiary->id,
                'reference' => $reference,
                'amount' => $amount,
                'fee' => $fee,
                'transaction_type' => 'bank_transfer',
                'currency' => $account->currency ?: 'INR',
                'transfer_mode' => $validated['transfer_mode'],
                'status' => 'under_processing',
                'beneficiary_name' => $beneficiary->beneficiary_name,
                'beneficiary_account_number' => $beneficiary->account_number,
                'beneficiary_ifsc' => $beneficiary->ifsc_code,
                'description' => $validated['description'] ?? null,
            ]);

            return [
                'transaction' => $transaction->fresh(),
                'account' => $account->fresh(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Your transfer has been submitted for processing.',
            'transaction' => $result['transaction'],
            'account' => $result['account'],
        ], 201);
    }
}
