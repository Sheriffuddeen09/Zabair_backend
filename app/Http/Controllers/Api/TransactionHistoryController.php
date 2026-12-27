<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TransferTransaction;
use App\Models\BillPayment;
use App\Models\UpiPayment;
use App\Models\MobileRecharge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionHistoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $hidden = DB::table('hidden_transaction_histories')
            ->where('user_id', $user->id)
            ->get()
            ->mapWithKeys(fn ($item) => [
                $item->source_type . ':' . $item->source_id => true,
            ]);

        $history = collect();

        // -------------------------------------
        // SEND MONEY + BANK TRANSFER
        // -------------------------------------

        $transfers = TransferTransaction::where('user_id', $user->id)
            ->latest()
            ->get();

        foreach ($transfers as $item) {
            $category = $item->transaction_type ?? 'send_money';

            $sourceType = 'transfer';

            if ($hidden->has($sourceType . ':' . $item->id)) {
                continue;
            }

            $isBankTransfer = $category === 'bank_transfer';

            $history->push([
                'id' => $sourceType . ':' . $item->id,
                'source_type' => $sourceType,
                'source_id' => $item->id,
                'type' => 'debit',
                'category' => $category,
                'title' => $isBankTransfer
                    ? 'Bank Transfer'
                    : 'Money Transfer',
                'description' => $item->beneficiary_name
                    ? 'To ' . $item->beneficiary_name
                    : ($item->description ?: 'Money Transfer'),
                'amount' => (float) $item->amount,
                'currency' => $item->currency ?: 'INR',
                'reference' => $item->reference,
                'status' => $item->status,
                'payment_mode' => $item->transfer_mode,
                'created_at' => $item->created_at,
            ]);
        }

        // -------------------------------------
        // BILL PAYMENTS
        // -------------------------------------

        $bills = BillPayment::where('user_id', $user->id)
            ->latest()
            ->get();

        foreach ($bills as $item) {
            $sourceType = 'bill';

            if ($hidden->has($sourceType . ':' . $item->id)) {
                continue;
            }

            $history->push([
                'id' => $sourceType . ':' . $item->id,
                'source_type' => $sourceType,
                'source_id' => $item->id,
                'type' => 'debit',
                'category' => 'bill_payment',
                'title' => 'Bill Payment',
                'description' => $item->biller_name,
                'amount' => (float) $item->amount,
                'currency' => $item->currency ?: 'INR',
                'reference' => $item->reference,
                'status' => $item->status,
                'payment_mode' => $item->payment_mode,
                'created_at' => $item->created_at,
            ]);
        }

        // -------------------------------------
        // UPI PAYMENTS
        // -------------------------------------

        $upiPayments = UpiPayment::where('user_id', $user->id)
            ->latest()
            ->get();

        foreach ($upiPayments as $item) {
            $sourceType = 'upi';

            if ($hidden->has($sourceType . ':' . $item->id)) {
                continue;
            }

            $history->push([
                'id' => $sourceType . ':' . $item->id,
                'source_type' => $sourceType,
                'source_id' => $item->id,
                'type' => 'debit',
                'category' => 'upi',
                'title' => 'UPI Payment',
                'description' => 'To ' . $item->recipient,
                'amount' => (float) $item->amount,
                'currency' => $item->currency ?: 'INR',
                'reference' => $item->reference,
                'status' => $item->status,
                'payment_mode' => $item->payment_mode,
                'created_at' => $item->created_at,
            ]);
        }

        // -------------------------------------
        // MOBILE RECHARGES
        // -------------------------------------

        $recharges = MobileRecharge::where('user_id', $user->id)
            ->latest()
            ->get();

        foreach ($recharges as $item) {
            $sourceType = 'recharge';

            if ($hidden->has($sourceType . ':' . $item->id)) {
                continue;
            }

            $history->push([
                'id' => $sourceType . ':' . $item->id,
                'source_type' => $sourceType,
                'source_id' => $item->id,
                'type' => 'debit',
                'category' => 'mobile_recharge',
                'title' => 'Mobile Recharge',
                'description' => ($item->operator_name ?: $item->operator)
                    . ' • ' . $item->phone_number,
                'amount' => (float) $item->amount,
                'currency' => $item->currency ?: 'INR',
                'reference' => $item->reference,
                'status' => $item->status,
                'payment_mode' => $item->payment_mode,
                'created_at' => $item->created_at,
            ]);
        }

        // -------------------------------------
        // ADD MONEY CREDITS
        // -------------------------------------

        $credits = DB::table('account_histories')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        foreach ($credits as $item) {
            $sourceType = 'add_money';

            if ($hidden->has($sourceType . ':' . $item->id)) {
                continue;
            }

            $history->push([
                'id' => $sourceType . ':' . $item->id,
                'source_type' => $sourceType,
                'source_id' => $item->id,
                'type' => 'credit',
                'category' => 'add_money',
                'title' => 'Add Money',
                'description' => $item->description ?: 'Money added to account',
                'amount' => (float) $item->amount,
                'currency' => $item->currency ?: 'INR',
                'reference' => $item->reference,
                'status' => $item->status,
                'payment_mode' => 'Add Money',
                'created_at' => $item->created_at,
            ]);
        }

        $history = $history
            ->sortByDesc(fn ($item) => $item['created_at'])
            ->values();

        return response()->json([
            'success' => true,
            'transactions' => $history,
            'counts' => [
                'all' => $history->count(),
                'debits' => $history->where('type', 'debit')->count(),
                'credits' => $history->where('type', 'credit')->count(),
            ],
        ]);
    }

    // -----------------------------------------
    // HIDE A TRANSACTION FROM STATEMENT
    // -----------------------------------------

    public function destroy(Request $request, string $sourceType, int $sourceId)
    {
        $user = $request->user();

        $allowedTypes = [
            'transfer',
            'bill',
            'upi',
            'recharge',
            'add_money',
        ];

        if (!in_array($sourceType, $allowedTypes, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid transaction type.',
            ], 422);
        }

        $exists = match ($sourceType) {
            'transfer' => TransferTransaction::where('user_id', $user->id)
                ->whereKey($sourceId)->exists(),

            'bill' => BillPayment::where('user_id', $user->id)
                ->whereKey($sourceId)->exists(),

            'upi' => UpiPayment::where('user_id', $user->id)
                ->whereKey($sourceId)->exists(),

            'recharge' => MobileRecharge::where('user_id', $user->id)
                ->whereKey($sourceId)->exists(),

            'add_money' => DB::table('account_histories')
                ->where('user_id', $user->id)
                ->where('id', $sourceId)
                ->exists(),
        };

        if (!$exists) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction not found.',
            ], 404);
        }

        DB::table('hidden_transaction_histories')->updateOrInsert(
            [
                'user_id' => $user->id,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ],
            [
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Transaction removed from your statement.',
        ]);
    }
}