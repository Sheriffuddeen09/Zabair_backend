<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BillPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillPaymentController extends Controller
{
    private const BILLERS = [
        'tata' => [
            'name' => 'Tata Power - Mumbai',
            'amount' => 2450,
        ],
        'adani' => [
            'name' => 'Adani Electricity',
            'amount' => 1890,
        ],
        'mgl' => [
            'name' => 'Mahanagar Gas Ltd (MGL)',
            'amount' => 870,
        ],
        'jio' => [
            'name' => 'JioFiber Broadband',
            'amount' => 1179,
        ],
        'airtel' => [
            'name' => 'Airtel DTH Digital TV',
            'amount' => 450,
        ],
        'fastag' => [
            'name' => 'NETC FASTag Recharge',
            'amount' => 1000,
        ],
    ];

    public function store(Request $request)
    {
        $validated = $request->validate([
            'biller_id' => ['required', 'string'],
            'consumer_number' => ['required', 'string', 'max:100'],
        ]);

        $biller = self::BILLERS[$validated['biller_id']] ?? null;

        if (!$biller) {
            throw ValidationException::withMessages([
                'biller_id' => ['Invalid biller selected.'],
            ]);
        }

        $payment = DB::transaction(function () use (
            $request,
            $validated,
            $biller
        ) {
            $user = $request->user();

            $account = $user->account()
                ->lockForUpdate()
                ->first();

            if (!$account) {
                throw ValidationException::withMessages([
                    'account' => ['Your bank account was not found.'],
                ]);
            }

            if (($account->status ?? 'active') !== 'active') {
                throw ValidationException::withMessages([
                    'account' => ['Your account is not active.'],
                ]);
            }

            // Bill amounts are denominated in INR.
            if ($account->currency !== 'INR') {
                throw ValidationException::withMessages([
                    'currency' => [
                        'Your account must use INR to pay this bill.',
                    ],
                ]);
            }

            $amountInPaise = (int) round($biller['amount'] * 100);
            $balanceInPaise = (int) round(
                (float) $account->balance * 100
            );

            if ($balanceInPaise < $amountInPaise) {
                throw ValidationException::withMessages([
                    'balance' => ['Insufficient account balance.'],
                ]);
            }

            $account->balance = number_format(
                ($balanceInPaise - $amountInPaise) / 100,
                2,
                '.',
                ''
            );

            $account->save();

            $reference = 'BILL/' . strtoupper(
                Str::random(10)
            );

            return BillPayment::create([
                'user_id' => $user->id,
                'account_id' => $account->id,
                'biller_id' => $validated['biller_id'],
                'biller_name' => $biller['name'],
                'consumer_number' => $validated['consumer_number'],
                'amount' => $biller['amount'],
                'currency' => 'INR',
                'reference' => $reference,
                'payment_mode' => 'Bill Pay',
                'status' => 'completed',
            ]);
        });

        $account = $request->user()->account;

        return response()->json([
            'success' => true,
            'message' => 'Bill payment successful.',

            'payment' => [
                'id' => $payment->id,
                'biller_name' => $payment->biller_name,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'reference' => $payment->reference,
                'status' => strtoupper($payment->status),
                'payment_mode' => $payment->payment_mode,
                'created_at' => $payment->created_at,
            ],

            'account' => [
                'balance' => $account->balance,
                'currency' => $account->currency,
                'account_number' => $account->account_number,
            ],
        ], 201);
    }
}
