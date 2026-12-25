<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UpiPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UpiPaymentController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipient' => [
                'required',
                'string',
                'max:150',
                'regex:/^([^\s@]+@[^\s@]+|\+?[0-9]{10,15})$/',
            ],
            'amount' => [
                'required',
                'numeric',
                'min:1',
                'max:1000000',
            ],
            'message' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $user = $request->user();

        // Uses the authenticated user's existing account relationship.
        $account = $user->account;

        if (!$account) {
            return response()->json([
                'success' => false,
                'message' => 'Your bank account could not be found.',
            ], 404);
        }

        if ($account->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your bank account is not active.',
            ], 422);
        }

        // This creates a payment request. It does not claim that
        // an external UPI payment has been completed.
        $payment = UpiPayment::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'recipient' => $validated['recipient'],
            'amount' => $validated['amount'],
            'currency' => $account->currency ?: 'INR',
            'message' => $validated['message'] ?? null,
            'reference' => 'UPI/' . strtoupper(Str::random(12)),
            'payment_mode' => 'UPI',
            'status' => 'under_processing',
        ]);

        $accountNumber = (string) $account->account_number;

        return response()->json([
            'success' => true,
            'message' => 'UPI payment request submitted.',
            'payment' => [
                'id' => $payment->id,
                'recipient' => $payment->recipient,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'reference' => $payment->reference,
                'status' => $payment->status,
                'payment_mode' => $payment->payment_mode,
                'message' => $payment->message,
                'created_at' => $payment->created_at,
                'completed_at' => $payment->completed_at,
            ],
            'debited_account' => [
                'account_type' => $account->account_type,
                'last4' => substr($accountNumber, -4),
            ],
        ], 201);
    }

    public function show(Request $request, UpiPayment $payment)
    {
        if ((int) $payment->user_id !== (int) $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'payment' => $payment,
        ]);
    }
}