<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Card;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CardPreferenceController extends Controller
{
    /**
     * Ensure the card belongs to the authenticated user.
     */
    private function ownedCard(Request $request, Card $card): Card
    {
        abort_unless(
            (int) $card->user_id === (int) $request->user()->id,
            404,
            'Card not found.'
        );

        return $card;
    }

    /**
     * Get saved card preferences.
     */
    public function show(Request $request, Card $card)
    {
        $card = $this->ownedCard($request, $card);

        $preference = $card->preferences()->firstOrCreate(
            ['card_id' => $card->id]
        );

        return response()->json([
            'success' => true,

            'preferences' => [
                'card_active_status' => $card->status === 'active',
                'online_ecommerce' => (bool) $preference->online_ecommerce,
                'contactless_nfc' => (bool) $preference->contactless_nfc,
                'international_transactions' =>
                    (bool) $preference->international_transactions,
            ],
        ]);
    }

    /**
     * Save card preferences.
     */
    public function update(Request $request, Card $card)
    {
        $card = $this->ownedCard($request, $card);

        $validated = $request->validate([
            'card_active_status' => ['required', 'boolean'],
            'online_ecommerce' => ['required', 'boolean'],
            'contactless_nfc' => ['required', 'boolean'],
            'international_transactions' => ['required', 'boolean'],
        ]);

        $result = DB::transaction(function () use ($card, $validated) {
            $lockedCard = Card::whereKey($card->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedCard->status = $validated['card_active_status']
                ? 'active'
                : 'frozen';

            $lockedCard->save();

            $preference = $lockedCard->preferences()->firstOrCreate(
                ['card_id' => $lockedCard->id]
            );

            $preference->update([
                'online_ecommerce' => $validated['online_ecommerce'],
                'contactless_nfc' => $validated['contactless_nfc'],
                'international_transactions' =>
                    $validated['international_transactions'],
            ]);

            return [
                'card' => $lockedCard->fresh(),
                'preferences' => $preference->fresh(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Card preferences updated successfully.',

            'card' => [
                'id' => $result['card']->id,
                'status' => $result['card']->status,
            ],

            'preferences' => [
                'card_active_status' =>
                    $result['card']->status === 'active',

                'online_ecommerce' =>
                    (bool) $result['preferences']->online_ecommerce,

                'contactless_nfc' =>
                    (bool) $result['preferences']->contactless_nfc,

                'international_transactions' =>
                    (bool) $result['preferences']->international_transactions,
            ],
        ]);
    }
}
