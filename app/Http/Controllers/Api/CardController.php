<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Card;
use Illuminate\Http\Request;

class CardController extends Controller
{
    /**
     * Return cards belonging to the authenticated user.
     */
    public function index(Request $request)
    {
        $cards = $request->user()
            ->cards()
            ->latest()
            ->get()
            ->map(function ($card) {
                return $this->formatCard($card);
            });

        return response()->json([
            'success' => true,
            'cards' => $cards,
        ]);
    }

    /**
     * Return one card belonging updatedSettings to the authenticated user.
     */
    public function show(Request $request, Card $card)
    {
        if ($card->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Card not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'card' => $this->formatCard($card),
        ]);
    }

    
public function sensitiveDetails(Request $request, Card $card)
{
    if ((int) $card->user_id !== (int) $request->user()->id) {
        return response()->json([
            'success' => false,
            'message' => 'Card not found.',
        ], 404);
    }

    if ($card->status !== 'active') {
        return response()->json([
            'success' => false,
            'message' => 'This card is not active.',
        ], 422);
    }

    $isDemoCard = $card->is_virtual && !$card->provider_card_id;

    return response()->json([
        'success' => true,
        'card' => [
            'id' => $card->id,
            'cardNumber' => $card->card_number,
            'first4' => $card->first4,
            'last4' => $card->last4,
            'cvv' => $isDemoCard ? $card->demo_cvv : null,
            'cardholderName' => $card->cardholder_name,
            'expiry' => sprintf(
                '%02d/%02d',
                (int) $card->expiry_month,
                ((int) $card->expiry_year) % 100
            ),
            'brand' => $card->brand,
            'cardType' => $card->card_type,
            'status' => $card->status,
            'isVirtual' => (bool) $card->is_virtual,
        ],
    ]);
}

    

private function formatCard(Card $card): array
{
    return [
        'id' => $card->id,
        'first4' => $card->first4,
        'last4' => $card->last4,
        'cardholderName' => $card->cardholder_name,
        'expiry' => $card->expiry_month . '/' .
            substr($card->expiry_year, -2),
        'brand' => $card->brand,
        'cardType' => $card->card_type,
        'status' => $card->status,
        'isVirtual' => $card->is_virtual,

        // Google Pay updateSettings
        'google_pay_status' => $card->google_pay_status,
    ];
}


public function demoGooglePayTokenize(Request $request, Card $card)
{
    $user = $request->user();

    if ((int) $card->user_id !== (int) $user->id) {
        return response()->json([
            'success' => false,
            'message' => 'Card not found.',
        ], 404);
    }

    if ($card->status !== 'active') {
        return response()->json([
            'success' => false,
            'message' => 'Only active cards can be added to Google Pay.',
        ], 422);
    }

    if ($card->google_pay_status === 'tokenized') {
        return response()->json([
            'success' => true,
            'message' => 'This card is already in Google Pay.',
            'card' => $card,
        ]);
    }

    $card->google_pay_status = 'tokenized';
    $card->save();

    return response()->json([
        'success' => true,
        'message' => 'Digital card successfully tokenized into wallet.',
        'card' => [
            'id' => $card->id,
            'google_pay_status' => $card->google_pay_status,
        ],
    ]);
}


    public function updateStatus(Request $request, Card $card)
{
    // Ensure the authenticated user owns this card.
    if ((int) $card->user_id !== (int) $request->user()->id) {
        return response()->json([
            'success' => false,
            'message' => 'Card not found.',
        ], 404);
    }

    $validated = $request->validate([
        'status' => ['required', 'in:active,frozen'],
    ]);

    $card->status = $validated['status'];
    $card->save();
    $card->refresh();

    return response()->json([
        'success' => true,
        'message' => $card->status === 'active'
            ? 'Card unfrozen successfully.'
            : 'Card frozen successfully.',
        'card' => $this->formatCard($card),
    ]);
}
     
    
public function updateSettings(Request $request, $cardId)
{
    $card = Card::where('id', $cardId)
        ->where('user_id', $request->user()->id)
        ->first();

    if (!$card) {
        return response()->json([
            'success' => false,
            'message' => 'Card not found.',
        ], 404);
    }

    $validated = $request->validate([
        'online_ecommerce' => ['sometimes', 'boolean'],
        'contactless_nfc' => ['sometimes', 'boolean'],
        'international_transactions' => ['sometimes', 'boolean'],

        'daily_pos_online_limit' => [
            'sometimes', 'required', 'integer', 'min:5000', 'max:200000',
        ],

        'daily_atm_limit' => [
            'sometimes', 'required', 'integer', 'min:5000', 'max:100000',
        ],
    ]);

    $control = $card->controls()->firstOrCreate([], [
        'online_ecommerce' => true,
        'contactless_nfc' => true,
        'international_transactions' => false,
        'daily_pos_online_limit' => 100000,
        'daily_atm_limit' => 50000,
    ]);

    $control->fill($validated);
    $control->save();
    $control->refresh();

    return response()->json([
        'success' => true,
        'message' => 'Card settings updated successfully.',

        'settings' => [
            'card_active_status' => $card->status === 'active',
            'online_ecommerce' => (bool) $control->online_ecommerce,
            'contactless_nfc' => (bool) $control->contactless_nfc,
            'international_transactions' => (bool) $control->international_transactions,
            'daily_pos_online_limit' => (int) $control->daily_pos_online_limit,
            'daily_atm_limit' => (int) $control->daily_atm_limit,
        ],
    ]);
}


    public function controls(Request $request, Card $card)
{
    if ((int) $card->user_id !== (int) $request->user()->id) {
        return response()->json([
            'success' => false,
            'message' => 'Card not found.',
        ], 404);
    }

    $control = $card->controls()->firstOrCreate([], [
        'online_ecommerce' => true,
        'contactless_nfc' => true,
        'international_transactions' => false,
        'daily_pos_online_limit' => 100000,
        'daily_atm_limit' => 50000,
    ]);

    return response()->json([
        'success' => true,
        'settings' => [
            'card_active_status' => $card->status === 'active',
            'online_ecommerce' => (bool) $control->online_ecommerce,
            'contactless_nfc' => (bool) $control->contactless_nfc,
            'international_transactions' => (bool) $control->international_transactions,
            'daily_pos_online_limit' => (int) $control->daily_pos_online_limit,
            'daily_atm_limit' => (int) $control->daily_atm_limit,
        ],
    ]);
}

    }
