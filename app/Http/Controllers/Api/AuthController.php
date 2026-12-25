<?php

namespace App\Http\Controllers\Api;
use App\Models\Card;
use App\Models\Account;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Validation\Rules\Password as PasswordRule;
use App\Mail\LoginOtpMail;
use App\Models\LoginOtp;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB; 
use Laravel\Sanctum\PersonalAccessToken;
use App\Services\AccountProvisioningService;
use Carbon\Carbon;


class AuthController extends Controller
{
    

public function devices(Request $request)
{
    $user = $request->user();

    $currentToken = $user->currentAccessToken();
    $currentTokenId = $currentToken?->id;

    $tokens = $user->tokens()
        ->latest('created_at')
        ->get()
        ->map(function ($token) use ($currentTokenId) {
            return [
                'id' => $token->id,
                'name' => preg_replace(
                    '/^mobile:\s*/',
                    '',
                    $token->name
                ),
                'created_at' => $token->created_at,
                'last_used_at' => $token->last_used_at,
                'is_current' => (int) $token->id === (int) $currentTokenId,
            ];
        });

    return response()->json([
        'success' => true,
        'devices' => $tokens,
    ]);
}

public function removeDevice(Request $request, $tokenId)
{
    $user = $request->user();

    $token = $user->tokens()
        ->where('id', $tokenId)
        ->first();

    if (!$token) {
        return response()->json([
            'success' => false,
            'message' => 'Device session not found.',
        ], 404);
    }

    if ((int) $token->id === (int) $user->currentAccessToken()?->id) {
        return response()->json([
            'success' => false,
            'message' => 'You cannot disconnect your current device here.',
        ], 422);
    }

    $token->delete();

    return response()->json([
        'success' => true,
        'message' => 'Device disconnected successfully.',
    ]);
}


private function sendLoginOtp($user): void
{
    $otp = (string) random_int(100000, 999999);

    // Replace any previous unused OTP.
    LoginOtp::where('user_id', $user->id)->delete();

    LoginOtp::create([
        'user_id' => $user->id,
        'otp_hash' => Hash::make($otp),
        'expires_at' => now()->addMinutes(5),
        'attempts' => 0,
        'last_sent_at' => now(),
    ]);

    // Send the OTP to the user's registered email.
    Mail::to($user->email)->send(
        new LoginOtpMail(
            $otp,
            $user->name ?? 'User'
        )
    );
}

/**
 * Mask email address for the mobile application.
 */
private function maskEmail(string $email): string
{
    $parts = explode('@', $email);

    if (count($parts) !== 2) {
        return 'your registered email';
    }

    $name = $parts[0];

    $visible = substr($name, 0, 2);

    return $visible . str_repeat('*', max(3, strlen($name) - 2))
        . '@' . $parts[1];
}

/**
 * Step 1: Validate login credentials and send OTP.
 */
public function login(Request $request)
{
    $validator = Validator::make($request->all(), [
        'username' => ['required', 'string'],
        'password' => ['required', 'string'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Please check your login details.',
            'errors' => $validator->errors(),
        ], 422);
    }

    $login = trim($request->username);

    $user = \App\Models\User::where('username', $login)
        ->orWhere('email', $login)
        ->orWhere('mobile', $login)
        ->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid username or password.',
        ], 401);
    }

    // A verified email is required for email OTP delivery.
    if (empty($user->email)) {
        return response()->json([
            'success' => false,
            'message' => 'Your account does not have an email address for verification.',
        ], 422);
    }

    try {
        $this->sendLoginOtp($user);
    } catch (\Throwable $e) {
        report($e);

        LoginOtp::where('user_id', $user->id)->delete();

        return response()->json([
            'success' => false,
            'message' => 'We could not send your verification code. Please try again.',
        ], 503);
    }

    return response()->json([
        'success' => true,
        'otp_required' => true,
        'message' => 'A verification code has been sent to your email.',
        'email' => $this->maskEmail($user->email),
    ]);

    
}

/**
 * Step 2: Verify OTP and issue Sanctum token.
 */
public function verifyLoginOtp(Request $request)
{
    $validator = Validator::make($request->all(), [
        'username' => ['required', 'string'],
        'otp' => ['required', 'digits:6'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Enter a valid 6-digit verification code.',
            'errors' => $validator->errors(),
        ], 422);
    }

    $login = trim($request->username);

    $user = \App\Models\User::where('username', $login)
        ->orWhere('email', $login)
        ->orWhere('mobile', $login)
        ->first();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unable to verify this login.',
        ], 401);
    }

    $result = DB::transaction(function () use ($user, $request) {
        $record = LoginOtp::where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if (!$record) {
            return 'missing';
        }

        if ($record->expires_at->isPast()) {
            $record->delete();

            return 'expired';
        }

        if ($record->attempts >= 5) {
            $record->delete();

            return 'locked';
        }

        if (!Hash::check($request->otp, $record->otp_hash)) {
            $record->increment('attempts');

            if ($record->fresh()->attempts >= 5) {
                $record->delete();

                return 'locked';
            }

            return 'incorrect';
        }

        // A valid OTP can only be used once.
        $record->delete();

        return 'verified';
    });

    if ($result !== 'verified') {
        $messages = [
            'missing' => 'No active verification code was found. Please request another code.',
            'expired' => 'Your verification code has expired. Please request a new one.',
            'locked' => 'Too many incorrect attempts. Please request a new code.',
            'incorrect' => 'The verification code is incorrect.',
        ];

        return response()->json([
            'success' => false,
            'message' => $messages[$result] ?? 'Verification failed.',
        ], 422);
    }

        $deviceName = trim(
            $request->input('device_name', 'Mobile device')
        );

        $deviceName = Str::limit($deviceName, 80);

        $token = $user->createToken(
            'mobile: ' . $deviceName
        )->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login verified successfully.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'mobile' => $user->mobile,
            ],
        ]);
}

/**
 * Resend login OTP.
 */
public function resendLoginOtp(Request $request)
{
    $validator = Validator::make($request->all(), [
        'username' => ['required', 'string'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Username is required.',
        ], 422);
    }

    $login = trim($request->username);

    $user = \App\Models\User::where('username', $login)
        ->orWhere('email', $login)
        ->orWhere('mobile', $login)
        ->first();

    if (!$user || empty($user->email)) {
        return response()->json([
            'success' => false,
            'message' => 'Unable to resend the verification code.',
        ], 422);
    }

    $existing = LoginOtp::where('user_id', $user->id)->first();

    if ($existing && $existing->last_sent_at &&
        $existing->last_sent_at->gt(now()->subSeconds(60))) {

        $remaining = 60 - now()->diffInSeconds($existing->last_sent_at);

        return response()->json([
            'success' => false,
            'message' => 'Please wait before requesting another code.',
            'retry_after' => max(1, $remaining),
        ], 429);
    }

    try {
        $this->sendLoginOtp($user);
    } catch (\Throwable $e) {
        report($e);

        LoginOtp::where('user_id', $user->id)->delete();

        return response()->json([
            'success' => false,
            'message' => 'Unable to send a new verification code. Please try again.',
        ], 503);
    }

    return response()->json([
        'success' => true,
        'message' => 'A new verification code has been sent.',
        'email' => $this->maskEmail($user->email),
    ]);
}


private function generateDemoCardNumber(): string
{
    do {
        // Generate a 16-digit simulated card number.
        $number = '3919' . str_pad(
            (string) random_int(0, 999999999999),
            12,
            '0',
            STR_PAD_LEFT
        );

        // Check that it is not already assigned.
        $exists = Card::where('last4', substr($number, -4))->exists();

    } while ($exists);

    return $number;
}

public function register(Request $request)
{
    $validator = Validator::make($request->all(), [
        'fullName' => ['required', 'string', 'max:255'],

        'mobile' => [
            'required',
            'string',
            'max:30',
            'unique:users,mobile',
        ],

        'email' => [
            'required',
            'email',
            'max:255',
            'unique:users,email',
        ],

        'dob' => ['required', 'date'],

        'accountType' => [
            'required',
            'in:Savings Advantage,Salary Account,YES Prosperity',
        ],

        'referenceNumber' => [
            'required',
            'string',
            'max:100',
            'unique:users,reference_number',
        ],

        'password' => [
            'required',
            'string',
            'min:8',
            'confirmed',
        ],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Please check your registration details.',
            'errors' => $validator->errors(),
        ], 422);
    }

    try {
        
$result = DB::transaction(function () use ($request) {

    // Generate unique customer ID.
    do {
        $customerId = (string) random_int(10000000, 99999999);
    } while (
        Account::where('customer_id', $customerId)->exists()
    );

    // Generate unique account number.
    $accountNumber = $this->generateUniqueAccountNumber(
        'account_number',
        14
    );

    // Create user.
    $user = User::create([
        'name' => trim($request->fullName),
        'username' => strtolower(trim($request->email)),
        'email' => strtolower(trim($request->email)),
        'mobile' => trim($request->mobile),
        'date_of_birth' => $request->dob,
        'account_type' => $request->accountType,
        'reference_number' => strtoupper(
            trim($request->referenceNumber)
        ),
        'password' => Hash::make($request->password),
    ]);

    // Create bank account.
    $account = Account::create([
        'user_id' => $user->id,
        'customer_id' => $customerId,
        'account_number' => $accountNumber,
        'account_type' => $request->accountType,
        'balance' => 0.00,

        // Use INR if this is your intended account currency.
        'currency' => 'INR',

        'status' => 'active',
        'ifsc_code' => config('app.account_routing_code'),
    ]);

    // Card expiry: three years.
    // Card expiry: three years.
$expiry = Carbon::now()->addYears(3);

$cardHolderName = strtoupper(trim($user->name));

// 1. Platinum Debit Card.
$debitCardNumber = $this->generateDemoCardNumber();
$debitDemoCvv = (string) random_int(100, 999);


$user->cards()->create([
    'cardholder_name' => $cardHolderName,
    'card_number' => $debitCardNumber,
    'demo_cvv' => $debitDemoCvv,
    'last4' => substr($debitCardNumber, -4),
    'first4' => substr($debitCardNumber, 0, 4),
    'expiry_month' => $expiry->format('m'),
    'expiry_year' => $expiry->format('Y'),
    'card_type' => 'debit',
    'brand' => null,
    'status' => 'active',
    'is_virtual' => true,
]);

// 2. Marquee Mastercard Credit Card.
$creditCardNumber = $this->generateDemoCardNumber();
$creditDemoCvv = (string) random_int(100, 999);

$user->cards()->create([
    'cardholder_name' => $cardHolderName,
    'card_number' => $creditCardNumber,
    'demo_cvv' => $creditDemoCvv,
    'first4' => substr($debitCardNumber, 0, 4),
    'last4' => substr($creditCardNumber, -4),
    'expiry_month' => $expiry->format('m'),
    'expiry_year' => $expiry->format('Y'),
    'card_type' => 'credit',
    'brand' => 'mastercard',
    'status' => 'active',
    'is_virtual' => true,
]);


    return [
        'user' => $user,
        'account' => $account,
    ];
});

        $user = $result['user'];
        $account = $result['account'];

        return response()->json([
            'success' => true,

            'message' => 'Your account has been created successfully.',

            'account_details' => [
                'account_holder' => $user->name,

                'customer_id' => $account->customer_id,

                'account_number' => $account->account_number,

                'account_type' => $account->account_type,

                'balance' => $account->balance,

                'currency' => $account->currency,

                'ifsc_code' => $account->ifsc_code,
                
                'account_status' => $account->status,
                ],

        ], 201);

    } catch (\Throwable $e) {

        report($e);

        return response()->json([
            'success' => false,
            'message' => 'Unable to create your account. Please try again.',
        ], 500);
    }
}

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'You have been logged out successfully.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATED USER
    |--------------------------------------------------------------------------
    */

    public function user(Request $request)
    {
        return response()->json([
            'success' => true,
            'user' => $this->userData($request->user()),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | FORGOT PASSWORD
    |--------------------------------------------------------------------------
    */

    public function forgotPassword(Request $request)
{
    $validator = Validator::make($request->all(), [
        'email' => ['required', 'email'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Enter a valid email address.',
            'errors' => $validator->errors(),
        ], 422);
    }

    try {
        $email = strtolower(trim($request->email));

        // Find registered user
        $user = \App\Models\User::where('email', $email)->first();

        // Do not reveal whether the email exists
        if (!$user) {
            return response()->json([
                'success' => true,
                'message' => 'If an account exists for this email, a password reset link has been sent.',
            ]);
        }

        // Generate reset token using Laravel
        $token = Password::broker()->createToken($user);

        // Get frontend URL from config/app.php
        $frontendUrl = rtrim(config('app.frontend_url'), '/');

        // Generate frontend reset URL
        $url = $frontendUrl . '/reset-password?' . http_build_query([
            'token' => $token,
            'email' => $email,
        ]);

        // Send custom MailForgetPassword email
        Mail::to($email)->send(
            new \App\Mail\MailForgetPassword($user, $url)
        );

        return response()->json([
            'success' => true,
            'message' => 'If an account exists for this email, a password reset link has been sent.',
        ]);

    } catch (\Illuminate\Auth\Passwords\TokenRepositoryInterface $e) {
        \Log::error('FORGOT PASSWORD ERROR', [
            'email' => $email ?? null,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Unable to process your password reset request.',
        ], 500);

    } catch (\Throwable $e) {
        \Log::error('FORGOT PASSWORD ERROR', [
            'email' => $email ?? null,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Unable to send password reset email. Please try again later.',
        ], 500);
    }
}

    /*
    |--------------------------------------------------------------------------
    | RESET PASSWORD
    |--------------------------------------------------------------------------
    */

    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => [
                'required',
                'confirmed',
                PasswordRule::min(8),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please correct the reset details.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $status = Password::reset(
            [
                'email' => strtolower($request->email),
                'password' => $request->password,
                'password_confirmation' => $request->password_confirmation,
                'token' => $request->token,
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Revoke all existing login tokens after password reset.
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'success' => true,
                'message' => 'Your password has been reset successfully. Please log in again.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'The password reset link is invalid or has expired.',
        ], 422);
    }

    /*
    |--------------------------------------------------------------------------
    | USER RESPONSE
    |--------------------------------------------------------------------------
    */

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'mobile' => $user->mobile,
            'date_of_birth' => $user->date_of_birth,
            'account_type' => $user->account_type,
            'reference_number' => $user->reference_number,
        ];
    }



/**
 * Generate a unique numeric account identifier.
 */
private function generateUniqueAccountNumber(
    string $column,
    int $length
): string {
    do {
        $number = '';

        for ($i = 0; $i < $length; $i++) {
            $number .= (string) random_int(0, 9);
        }

        $exists = User::where($column, $number)->exists();

    } while ($exists);

    return $number;
}

}
