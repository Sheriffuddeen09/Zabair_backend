<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProfileSecurityController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\CardController; 
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\CardPreferenceController;
use App\Http\Controllers\Api\CardConsoleController;
use App\Http\Controllers\Api\CardPinController;
use App\Http\Controllers\Api\ChequeScanController;
use App\Http\Controllers\Api\SendMoneyController;
use App\Http\Controllers\Api\BankTransferController;
use App\Http\Controllers\Api\UpiPaymentController;
use App\Http\Controllers\Api\BillPaymentController;
use App\Http\Controllers\Api\MobileRechargeController;
use App\Http\Controllers\Api\DirectBankTransferController;
use App\Http\Controllers\Api\TransactionHistoryController;



Route::middleware('auth:sanctum')->group(function () {

    Route::delete(
        '/bank-transfer/beneficiaries/{id}',
        [SendMoneyController::class, 'destroy']
    );

    Route::post(
        '/bank-transfer/direct-send',
        [DirectBankTransferController::class, 'transfer']
    );
});

Route::middleware('auth:sanctum')->group(function () {


    Route::get(
        '/transaction-history',
        [TransactionHistoryController::class, 'index']
    );

    Route::delete(
        '/transaction-history/{sourceType}/{sourceId}',
        [TransactionHistoryController::class, 'destroy']
    );
    Route::post(
        '/mobile-recharges',
        [MobileRechargeController::class, 'store']
    );

    Route::get(
        '/mobile-recharges',
        [MobileRechargeController::class, 'index']
    );

    Route::get(
        '/mobile-recharges/{id}',
        [MobileRechargeController::class, 'show']
    );

});

// /account/demo-credit

Route::middleware('auth:sanctum')->group(function () {
    Route::post(
        '/bill-payments',
        [BillPaymentController::class, 'store']
    );

});

Route::middleware('auth:sanctum')->prefix('upi')->group(function () {
    Route::post('/payments', [
        UpiPaymentController::class,
        'store',
    ]);

    Route::get('/payments/{payment}', [
        UpiPaymentController::class,
        'show',
    ]);
});

Route::middleware('auth:sanctum')->prefix('bank-transfer')->group(function () {
    Route::get('/beneficiaries', [
        SendMoneyController::class,
        'beneficiaries'
    ]);

    Route::post('/beneficiaries', [
        SendMoneyController::class,
        'saveBeneficiary'
    ]);

    Route::get('/mpin/status', [
        SendMoneyController::class,
        'mpinStatus'
    ]);

    Route::post('/mpin', [
        SendMoneyController::class,
        'createMpin'
    ]);

    Route::post('/send', [
        SendMoneyController::class,
        'transfer'
    ]);
});

 
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/cheques/scan', [ChequeScanController::class, 'store']);
    Route::post('/qr/validate', [ChequeScanController::class, 'validateQr']);
});
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/card-console', [CardConsoleController::class, 'show']);
    
    
    Route::post(
        '/cards/{card}/pin',
        [CardPinController::class, 'update']
    );

});

Route::middleware('auth:sanctum')->group(function () {

    Route::get(
        '/cards/{card}/preferences',
        [CardPreferenceController::class, 'show']
    );

    Route::patch(
        '/cards/{card}/preferences',
        [CardPreferenceController::class, 'update']
    );

});

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/account', [
        AccountController::class,
        'show',
    ]);

    Route::post('/account/demo-credit', [
        AccountController::class,
        'demoCredit',
    ]);

    Route::patch('/account/demo-balance', [
    AccountController::class,
    'updateDemoBalance',
]);

});


Route::middleware('auth:sanctum')->group(function () {

    Route::get('/cards', [CardController::class, 'index']);

    Route::patch(
    '/cards/{cardId}/settings',
    [CardController::class, 'updateSettings']
);

    Route::get('/cards/{card}', [CardController::class, 'show']);

    Route::post(
    '/cards/{card}/google-pay/demo-tokenize',
    [CardController::class, 'demoGooglePayTokenize']
    );

    Route::get('/cards/{card}/controls', [CardController::class, 'controls']);

    Route::patch('/cards/{card}/controls', [
        CardController::class,
        'updateSettings'
    ]);
    Route::patch('/cards/{card}/status', [
        CardController::class,
        'updateStatus'
    ]);

    Route::get('/cards/{card}/sensitive-details', [
        CardController::class,
        'sensitiveDetails'
    ]);

});
// /account/demo-credit
Route::middleware('auth:sanctum')->get('/home', [
    HomeController::class,
    'index',
]);
// controls
Route::middleware('auth:sanctum')->prefix('profile/security')->group(function () {
    Route::get('/', [ProfileSecurityController::class, 'show']);

    Route::put('/preferences', [
        ProfileSecurityController::class,
        'updatePreferences'
    ]);

    Route::put('/mpin', [
        ProfileSecurityController::class,
        'updateMpin'
    ]);

    Route::get('/devices', [
        ProfileSecurityController::class,
        'devices'
    ]);

    Route::delete('/devices/{tokenId}', [
        ProfileSecurityController::class,
        'revokeDevice'
    ]);
});


Route::middleware('auth:sanctum')->group(function () {

    Route::get('/profile', [ProfileController::class, 'show']);

});

Route::middleware('auth:sanctum')->group(function () {
    Route::get(
        '/profile/security/devices',
        [AuthController::class, 'devices']
    );

    Route::delete(
        '/profile/security/devices/{tokenId}',
        [AuthController::class, 'removeDevice']
    );
});

Route::prefix('')->group(function () {

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1');
 
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:5,1');

    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1');


        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1');

        Route::post('/verify-login-otp', [AuthController::class, 'verifyLoginOtp'])
            ->middleware('throttle:10,1');

        Route::post('/resend-login-otp', [AuthController::class, 'resendLoginOtp'])
            ->middleware('throttle:5,1');

});

 

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', [AuthController::class, 'user']);

    Route::post('/logout', [AuthController::class, 'logout']);

});
