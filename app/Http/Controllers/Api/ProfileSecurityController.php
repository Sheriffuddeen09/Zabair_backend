<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProfileSecurityController extends Controller
{
    private function settings($user)
    {
        return $user->securitySettings()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'biometric_enabled' => false,
                'sms_alerts' => true,
                'monthly_statements' => true,
                'promotions' => true,
            ]
        );
    }

    /**
     * Get security preferences.
     */
    public function show(Request $request)
    {
        $user = $request->user();
        $settings = $this->settings($user);

        return response()->json([
            'success' => true,
            'settings' => [
                'biometric_enabled' => (bool) $settings->biometric_enabled,
                'sms_alerts' => (bool) $settings->sms_alerts,
                'monthly_statements' => (bool) $settings->monthly_statements,
                'promotions' => (bool) $settings->promotions,
                'has_mpin' => !empty($user->transaction_mpin),
            ],
        ]);
    }

    /**
     * Update preferences.
     */
    public function updatePreferences(Request $request)
    {
        $validated = $request->validate([
            'biometric_enabled' => ['sometimes', 'boolean'],
            'sms_alerts' => ['sometimes', 'boolean'],
            'monthly_statements' => ['sometimes', 'boolean'],
            'promotions' => ['sometimes', 'boolean'],
        ]);

        if (empty($validated)) {
            return response()->json([
                'success' => false,
                'message' => 'No preferences were supplied.',
            ], 422);
        }

        $settings = $this->settings($request->user());

        $settings->fill($validated)->save();

        return response()->json([
            'success' => true,
            'message' => 'Preferences updated successfully.',
            'settings' => $settings->only([
                'biometric_enabled',
                'sms_alerts',
                'monthly_statements',
                'promotions',
            ]),
        ]);
    }

    public function updateMpin(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_mpin' => [
                'required_if:has_existing_mpin,1',
                'nullable',
                'digits:6',
            ],
            'new_mpin' => [
                'required',
                'digits:6',
                'confirmed',
            ],
        ]);

        if (!empty($user->transaction_mpin)) {
            if (
                empty($validated['current_mpin']) ||
                !Hash::check(
                    $validated['current_mpin'],
                    $user->transaction_mpin
                )
            ) {
                throw ValidationException::withMessages([
                    'current_mpin' => [
                        'Your current MPIN is incorrect.',
                    ],
                ]);
            }
        }

        $user->transaction_mpin = Hash::make(
            $validated['new_mpin']
        );

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Your MPIN has been saved successfully.',
        ]);
    }

    public function devices(Request $request)
    {
        $user = $request->user();

        $currentToken = $user->currentAccessToken();
        $currentTokenId = $currentToken?->id;

        $tokens = $user->tokens()
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'devices' => $tokens->map(function ($token) use ($currentTokenId) {
                $name = $token->name ?? 'Mobile device';

                return [
                    'id' => $token->id,
                    'name' => preg_replace('/^mobile:\s*/i', '', $name),
                    'created_at' => $token->created_at,
                    'is_current' => $token->id == $currentTokenId,
                ];
            })->values(),
        ]);
    }

    /**
     * Revoke one of the user's other devices.
     */
    public function revokeDevice(Request $request, $tokenId)
    {
        $user = $request->user();

        $currentToken = $user->currentAccessToken();

        if ($currentToken && (string) $currentToken->id === (string) $tokenId) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot remove the device you are currently using.',
            ], 422);
        }

        $token = $user->tokens()
            ->where('id', $tokenId)
            ->first();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Device not found.',
            ], 404);
        }

        $token->delete();

        return response()->json([
            'success' => true,
            'message' => 'Device disconnected successfully.',
        ]);
    }
}
