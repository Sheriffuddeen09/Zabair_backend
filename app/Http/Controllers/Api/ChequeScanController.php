<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChequeScanController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'cheque_image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:10240',
            ],
        ]);

        $user = $request->user();

        $path = $request->file('cheque_image')->store(
                'cheques/' . $user->id,
                'local'
            );

         

        return response()->json([
            'success' => true,
            'message' => 'Cheque image uploaded successfully. It is awaiting processing.',
            'data' => [
                'reference' => (string) Str::uuid(),
                'status' => 'pending',
                'image_path' => $path,
                'uploaded_at' => now()->toISOString(),
            ],
        ], 201);
    }

    public function validateQr(Request $request)
    {
        $validated = $request->validate([
            'qr_data' => ['required', 'string', 'max:5000'],
        ]);

        /*
         * Connect your payment provider or internal payment
         * verification service here. Never assume that a QR
         * code is valid simply because it was scanned.
         */

        return response()->json([
            'success' => true,
            'message' => 'QR code received. Payment verification is not yet configured.',
            'data' => [
                'status' => 'pending_verification',
            ],
        ]);
    }
}