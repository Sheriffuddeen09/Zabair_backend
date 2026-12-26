<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MobileRecharge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MobileRechargeController extends Controller
{
    /**
     * Indian mobile networks and recharge plans.
     */
    private const OPERATORS = [

        'jio' => [
            'name' => 'Jio Prepaid',

            'plans' => [
                'jio299' => [
                    'amount' => 299,
                    'validity' => '28 Days',
                    'description' => '1.5GB/day • Unlimited Calls + 100 SMS/day',
                ],

                'jio666' => [
                    'amount' => 666,
                    'validity' => '84 Days',
                    'description' => '1.5GB/day • Unlimited Calls + 100 SMS/day',
                ],

                'jio899' => [
                    'amount' => 899,
                    'validity' => '84 Days',
                    'description' => '2GB/day • Unlimited 5G + OTT Benefits',
                ],

                'jio2999' => [
                    'amount' => 2999,
                    'validity' => '365 Days',
                    'description' => '2.5GB/day • Annual Plan',
                ],
            ],
        ],

        'airtel' => [
            'name' => 'Airtel India',

            'plans' => [
                'airtel299' => [
                    'amount' => 299,
                    'validity' => '28 Days',
                    'description' => '1.5GB/day • Unlimited Calls + 100 SMS/day',
                ],

                'airtel666' => [
                    'amount' => 666,
                    'validity' => '84 Days',
                    'description' => '1.5GB/day • Unlimited Calls',
                ],

                'airtel899' => [
                    'amount' => 899,
                    'validity' => '84 Days',
                    'description' => '2GB/day • Unlimited 5G + OTT Benefits',
                ],

                'airtel2999' => [
                    'amount' => 2999,
                    'validity' => '365 Days',
                    'description' => '2.5GB/day • Annual Plan',
                ],
            ],
        ],

        'vi' => [
            'name' => 'Vi (Vodafone)',

            'plans' => [
                'vi299' => [
                    'amount' => 299,
                    'validity' => '28 Days',
                    'description' => '1.5GB/day • Unlimited Calls + SMS',
                ],

                'vi666' => [
                    'amount' => 666,
                    'validity' => '84 Days',
                    'description' => '1.5GB/day • Unlimited Calls',
                ],

                'vi899' => [
                    'amount' => 899,
                    'validity' => '84 Days',
                    'description' => '2GB/day • Data Benefits',
                ],

                'vi2999' => [
                    'amount' => 2999,
                    'validity' => '365 Days',
                    'description' => 'Annual Recharge Plan',
                ],
            ],
        ],

    ];


    /**
     * Process Indian mobile recharge.
     */
    public function store(Request $request)
    {
        // =========================================
        // VALIDATE REQUEST
        // =========================================

        $validated = $request->validate([

            'mobile_number' => [
                'required',
                'string',
                'regex:/^[6-9][0-9]{9}$/',
            ],

            'operator' => [
                'required',
                'string',
                'in:jio,airtel,vi',
            ],

            'plan_id' => [
                'required',
                'string',
            ],

        ], [

            'mobile_number.required' =>
                'Please enter your Indian mobile number.',

            'mobile_number.regex' =>
                'Enter a valid 10-digit Indian mobile number.',

            'operator.in' =>
                'Select a valid Indian mobile network.',

            'plan_id.required' =>
                'Please select a recharge plan.',

        ]);


        // =========================================
        // GET OPERATOR
        // =========================================

        $operator = self::OPERATORS[$validated['operator']] ?? null;

        if (!$operator) {

            throw ValidationException::withMessages([
                'operator' => [
                    'Invalid Indian mobile network selected.',
                ],
            ]);

        }


        // =========================================
        // GET RECHARGE PLAN
        // =========================================

        $plan = $operator['plans'][$validated['plan_id']] ?? null;

        if (!$plan) {

            throw ValidationException::withMessages([
                'plan_id' => [
                    'Invalid recharge plan selected.',
                ],
            ]);

        }


        $user = $request->user();


        // =========================================
        // PROCESS TRANSACTION
        // =========================================

        $recharge = DB::transaction(function () use (
            $user,
            $validated,
            $operator,
            $plan
        ) {

            // Lock account to prevent simultaneous debits.
            $account = $user->account()
                ->lockForUpdate()
                ->first();


            if (!$account) {

                throw ValidationException::withMessages([
                    'account' => [
                        'Your bank account was not found.',
                    ],
                ]);

            }


            // =====================================
            // CHECK ACCOUNT CURRENCY
            // =====================================

            if (strtoupper($account->currency) !== 'INR') {

                throw ValidationException::withMessages([
                    'currency' => [
                        'Select your Indian Rupee account for this recharge.',
                    ],
                ]);

            }


            // =====================================
            // CHECK ACCOUNT STATUS
            // =====================================

            if (strtolower($account->status) !== 'active') {

                throw ValidationException::withMessages([
                    'account' => [
                        'Your account is not active. Recharge is unavailable.',
                    ],
                ]);

            }


            // =====================================
            // CHECK BALANCE
            // =====================================

            $amount = (int) $plan['amount'];

            // INR uses paise as its minor unit.
            $balanceInPaise = (int) round(
                (float) $account->balance * 100
            );

            $amountInPaise = $amount * 100;


            if ($balanceInPaise < $amountInPaise) {

                throw ValidationException::withMessages([
                    'balance' => [
                        'Insufficient account balance.',
                    ],
                ]);

            }


            // =====================================
            // DEBIT ACCOUNT
            // =====================================

            $account->balance = number_format(
                ($balanceInPaise - $amountInPaise) / 100,
                2,
                '.',
                ''
            );

            $account->save();


            // =====================================
            // GENERATE REFERENCE
            // =====================================

            $reference = 'INST/' . strtoupper(
                Str::random(12)
            );


            // =====================================
            // SAVE RECHARGE TRANSACTION
            // =====================================

            return MobileRecharge::create([

                'user_id' => $user->id,

                'account_id' => $account->id,

                'phone_number' => $validated['mobile_number'],

                'operator' => $validated['operator'],

                'operator_name' => $operator['name'],

                'plan_id' => $validated['plan_id'],

                'amount' => $amount,

                'currency' => 'INR',

                'reference' => $reference,

                'payment_mode' => 'Instant',

                'status' => 'completed',

            ]);

        });


        // =========================================
        // GET UPDATED ACCOUNT
        // =========================================

        $account = $user->account()->first();


        // =========================================
        // RETURN RESPONSE
        // =========================================

        return response()->json([

            'success' => true,

            'message' => 'Mobile recharge successful.',

            'recharge' => [

                'id' => $recharge->id,

                'mobile_number' => $recharge->phone_number,

                'operator' => $recharge->operator,

                'operator_name' => $recharge->operator_name,

                'plan_id' => $recharge->plan_id,

                'amount' => $recharge->amount,

                'currency' => $recharge->currency,

                'reference' => $recharge->reference,

                'status' => strtoupper($recharge->status),

                'payment_mode' => $recharge->payment_mode,

                'created_at' => $recharge->created_at,

            ],

            'account' => [

                'account_number' => $account->account_number,

                'balance' => $account->balance,

                'currency' => $account->currency,

            ],

        ], 201);
    }


    /**
     * Return authenticated user's recharge history.
     */
    public function index(Request $request)
    {
        $recharges = MobileRecharge::where(
            'user_id',
            $request->user()->id
        )
            ->latest()
            ->paginate(15);

        return response()->json([

            'success' => true,

            'recharges' => $recharges,

        ]);
    }


    /**
     * Show one recharge receipt.
     */
    public function show(Request $request, $id)
    {
        $recharge = MobileRecharge::where(
            'user_id',
            $request->user()->id
        )->findOrFail($id);

        return response()->json([

            'success' => true,

            'recharge' => $recharge,

        ]);
    }
}
