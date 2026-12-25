<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Card;
use Illuminate\Http\Request;

class CardPinController extends Controller
{
    public function update(Request $request, Card $card)
    {
        abort_unless(
            (int) $card->user_id === (int) $request->user()->id,
            404,
            'Card not found.'
        );

        $validated = $request->validate([
            'pin' => ['required', 'digits:4'],
            'pin_confirmation' => ['required', 'same:pin'],
        ]);

        
        return response()->json([
            'success' => false,
            'message' => 'Card PIN management is not yet connected to the card issuer.',
        ], 501);
    }
}
