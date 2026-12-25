<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ProfileController extends Controller
{
    /**
     * Get the currently authenticated user's profile.
     */
    public function show(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        /*
        |--------------------------------------------------------------------------
        | GET CUSTOMER ACCOUNT
        |--------------------------------------------------------------------------
        */

        $account = Account::where('user_id', $user->id)->first();

        /*
        |--------------------------------------------------------------------------
        | DATE OF BIRTH
        |--------------------------------------------------------------------------
        */

        $dob = $user->date_of_birth ?? $user->dob ?? null;

        if ($dob && !($dob instanceof \Carbon\CarbonInterface)) {
            try {
                $dob = Carbon::parse($dob);
            } catch (\Throwable $e) {
                $dob = null;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | MASK REGISTERED MOBILE
        |--------------------------------------------------------------------------
        */

        $mobile = (string) ($user->mobile ?? $user->phone ?? '');

        $maskedMobile = $mobile
            ? str_repeat('x', max(0, strlen($mobile) - 3))
                . substr($mobile, -3)
            : null;

        /*
        |--------------------------------------------------------------------------
        | CUSTOMER ID
        |--------------------------------------------------------------------------
        */

        $customerId = $user->customer_id
            ?? $account?->customer_id
            ?? null;

        /*
        |--------------------------------------------------------------------------
        | ACCOUNT INFORMATION
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'success' => true,
            'message' => 'Profile retrieved successfully.',

            'profile' => [
                'id' => $user->id,

                'full_name' => $user->full_name
                    ?? $user->name
                    ?? '',

                'date_of_birth' => $dob
                    ? $dob->format('dmY')
                    : null,

                'customer_id' => $customerId,

                'registered_mobile' => $maskedMobile,

                'mobile' => $maskedMobile,

                'email' => $user->email,

                // PAN is retrieved from the user's saved KYC information.
                'pan_number' => $user->reference_number ?? null,

                'kyc_status' => $user->kyc_status ?? 'pending',

                'home_branch' => $user->home_branch ?? null,

                // Account information comes from accounts table.
                'account_number' => $account?->account_number,

                'account_type' => $account?->account_type,

                'ifsc_code' => $account?->ifsc_code
                    ?? $user->ifsc_code
                    ?? null,

                'account_status' => $account?->status
                    ?? $account?->account_status
                    ?? 'active',
            ],
        ]);
    }
}
