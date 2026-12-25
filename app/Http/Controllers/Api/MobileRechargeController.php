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
     * Nigerian mobile networks and recharge plans.
     */
    private const OPERATORS = [
        'mtn' => [
            'name' => 'MTN Nigeria',
            'plans' => [
                'mtn100' => [
                    'amount' => 100,
                    'validity' => 'Airtime',
                    'description' => 'MTN airtime recharge',
                ],
                'mtn200' => [
                    'amount' => 200,
                    'validity' => 'Airtime',
                    'description' => 'MTN airtime recharge',
                ],
                'mtn500' => [
                    'amount' => 500,
                    'validity' => 'Airtime',
                    'description' => 'MTN airtime recharge',
                ],
                'mtn1000' => [
                    'amount' => 1000,
                    'validity' => 'Airtime',
                    'description' => 'MTN airtime recharge',
                ],
            ],
        ],

        'airtel' => [
            'name' => 'Airtel Nigeria',
            'plans' => [
                'airtel100' => [
                    'amount' => 100,
                    'validity' => 'Airtime',
                    'description' => 'Airtel airtime recharge',
                ],
                'airtel200' => [
                    'amount' => 200,
                    'validity' => 'Airtime',
                    'description' => 'Airtel airtime recharge',
                ],
                'airtel500' => [
                    'amount' => 500,
                    'validity' => 'Airtime',
                    'description' => 'Airtel airtime recharge',
                ],
                'airtel1000' => [
                    'amount' => 1000,
                    'validity' => 'Airtime',
                    'description' => 'Airtel airtime recharge',
                ],
            ],
        ],

        'glo' => [
            'name' => 'Glo Nigeria',
            'plans' => [
                'glo100' => [
                    'amount' => 100,
                    'validity' => 'Airtime',
                    'description' => 'Glo airtime recharge',
                ],
                'glo200' => [
                    'amount' => 200,
                    'validity' => 'Airtime',
                    'description' => 'Glo airtime recharge',
                ],
                'glo500' => [
                    'amount' => 500,
                    'validity' => 'Airtime',
                    'description' => 'Glo airtime recharge',
                ],
                'glo1000' => [
                    'amount' => 1000,
                    'validity' => 'Airtime',
                    'description' => 'Glo airtime recharge',
                ],
            ],
        ],

        '9mobile' => [
            'name' => '9mobile',
            'plans' => [
                '9mobile100' => [
                    'amount' => 100,
                    'validity' => 'Airtime',
                    'description' => '9mobile airtime recharge',
                ],
                '9mobile200' => [
                    'amount' => 200,
                    'validity' => 'Airtime',
                    'description' => '9mobile airtime recharge',
                ],
                '9mobile500' => [
                    'amount' => 500,
                    'validity' => 'Airtime',
                    'description' => '9mobile airtime recharge',
                ],
                '9mobile1000' => [
                    'amount' => 1000,
                    'validity' => 'Airtime',
                    'description' => '9mobile airtime recharge',
                ],
            ],
        ],
    ];

    /**
     * Process mobile recharge.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'mobile_number' => [
                'required',
                'regex:/^0[0-9]{10}$/',
            ],

            'operator' => [
                'required',
                'string',
            ],

            'plan_id' => [
                'required',
                'string',
            ],
        ], [
            'mobile_number.regex' =>
                'Enter a valid 11-digit Nigerian phone number.',
        ]);

        $operator = self::OPERATORS[$validated['operator']] ?? null;

        if (!$operator) {
            throw ValidationException::withMessages([
                'operator' => ['Invalid mobile network selected.'],
            ]);
        }

        $plan = $operator['plans'][$validated['plan_id']] ?? null;

        if (!$plan) {
            throw ValidationException::withMessages([
                'plan_id' => ['Invalid recharge plan selected.'],
            ]);
        }

        $user = $request->user();

        $recharge = DB::transaction(function () use (
            $user,
            $validated,
            $operator,
            $plan
        ) {
            $account = $user->account()
                ->lockForUpdate()
                ->first();

            if (!$account) {
                throw ValidationException::withMessages([
                    'account' => ['Your bank account was not found.'],
                ]);
            }

            if (strtoupper($account->currency) !== 'NGN') {
                throw ValidationException::withMessages([
                    'currency' => [
                        'Select your Nigerian Naira account for this recharge.',
                    ],
                ]);
            }

            if (strtolower($account->status) !== 'active') {
                throw ValidationException::withMessages([
                    'account' => [
                        'Your account is not active. Recharge is unavailable.',
                    ],
                ]);
            }

            $amount = (int) $plan['amount'];

            $balanceInKobo = (int) round(
                (float) $account->balance * 100
            );

            $amountInKobo = $amount * 100;

            if ($balanceInKobo < $amountInKobo) {
                throw ValidationException::withMessages([
                    'balance' => [
                        'Insufficient account balance.',
                    ],
                ]);
            }

            // Debit the account.
            $account->balance = number_format(
                ($balanceInKobo - $amountInKobo) / 100,
                2,
                '.',
                ''
            );

            $account->save();

            // Generate transaction reference.
            $reference = 'INST/' . strtoupper(
                Str::random(12)
            );

            // Save recharge transaction.
            return MobileRecharge::create([
                'user_id' => $user->id,
                'account_id' => $account->id,

                'phone_number' => $validated['mobile_number'],

                'operator' => $validated['operator'],

                'operator_name' => $operator['name'],

                'plan_id' => $validated['plan_id'],

                'amount' => $amount,

                'currency' => 'NGN',

                'reference' => $reference,

                'payment_mode' => 'Instant',

                'status' => 'completed',
            ]);
        });

        $account = $user->account()->first();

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