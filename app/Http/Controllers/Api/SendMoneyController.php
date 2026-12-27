<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Beneficiary;
use App\Models\TransferTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SendMoneyController extends Controller
{
    public function beneficiaries(Request $request)
    {
        $items = $request->user()
            ->beneficiaries()
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'beneficiaries' => $items,
        ]);
    }

    public function saveBeneficiary(Request $request)
    {
        $validated = $request->validate([
            'beneficiary_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'regex:/^\d{9,20}$/'],
            'ifsc_code' => ['required', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
        ]);

        $beneficiary = Beneficiary::firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'account_number' => $validated['account_number'],
                'ifsc_code' => $validated['ifsc_code'],
            ],
            [
                'beneficiary_name' => $validated['beneficiary_name'],
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Beneficiary saved successfully.',
            'beneficiary' => $beneficiary,
        ], 201);
    }

    public function mpinStatus(Request $request)
    {
        return response()->json([
            'success' => true,
            'has_mpin' => !empty($request->user()->transfer_mpin),
        ]);
    }

    public function createMpin(Request $request)
    {
        $validated = $request->validate([
            'mpin' => ['required', 'digits:4'],
            'mpin_confirmation' => ['required', 'same:mpin'],
        ]);

        $user = $request->user();

        if (!empty($user->transfer_mpin)) {
            return response()->json([
                'success' => false,
                'message' => 'You have already created your transfer MPIN.',
            ], 422);
        }

        $user->transfer_mpin = Hash::make($validated['mpin']);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Your transfer MPIN has been created.',
        ]);
    }

    public function transfer(Request $request)
    {
        $validated = $request->validate([
            'beneficiary_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'transfer_mode' => ['required', 'in:IMPS,NEFT,RTGS'],
            'mpin' => ['required', 'digits:4'],
            'description' => ['nullable', 'string', 'max:150'],
        ]);

        $user = $request->user();

        if (!$user->transfer_mpin ||
            !Hash::check($validated['mpin'], $user->transfer_mpin)) {
            throw ValidationException::withMessages([
                'mpin' => ['The MPIN you entered is incorrect.'],
            ]);
        }

        $beneficiary = $user->beneficiaries()
            ->find($validated['beneficiary_id']);

        if (!$beneficiary) {
            return response()->json([
                'success' => false,
                'message' => 'Beneficiary not found.',
            ], 404);
        }

        $result = DB::transaction(function () use (
            $user,
            $beneficiary,
            $validated
        ) {
            $account = Account::where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$account) {
                throw ValidationException::withMessages([
                    'account' => ['Your bank account was not found.'],
                ]);
            }

            if ($account->status !== 'active') {
                throw ValidationException::withMessages([
                    'account' => ['Your bank account is not active.'],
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

            $reference = 'IMPS/' . strtoupper(Str::random(12));

            $account->balance = (float) $account->balance - $total;
            $account->save();

            $transaction = TransferTransaction::create([
                'user_id' => $user->id,
                'account_id' => $account->id,
                'beneficiary_id' => $beneficiary->id,
                'reference' => $reference,
                'amount' => $amount,
                'fee' => $fee,
                'transaction_type' => 'send_money',
                'currency' => $account->currency ?: 'INR',
                'transfer_mode' => $validated['transfer_mode'],
                'status' => 'under_processing',
                'beneficiary_name' => $beneficiary->beneficiary_name,
                'beneficiary_account_number' => $beneficiary->account_number,
                'beneficiary_ifsc' => $beneficiary->ifsc_code,
                'description' => $validated['description'] ?? null,
            ]);

            return [
                'transaction' => $transaction,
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

    public function destroy(Request $request, $id)
{
    $beneficiary = Beneficiary::where(
        'user_id',
        $request->user()->id
    )->findOrFail($id);

    $beneficiary->delete();

    return response()->json([
        'success' => true,
        'message' => 'Beneficiary removed successfully.',
    ]);
}

}  