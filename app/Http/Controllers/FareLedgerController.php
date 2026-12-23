<?php

namespace App\Http\Controllers;

use App\Models\FareLedger;
use App\Services\SqliteImmediateTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class FareLedgerController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = $validated['month'] ?? now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $user = $request->user();

        $query = FareLedger::with(['ride.originPoint', 'ride.destinationPoint', 'driver.paymentMethod', 'rider.paymentMethod', 'settledBy'])
            ->whereBetween('created_at', [$start, $end]);
        if ($user->isDriver()) {
            $query->where('driver_id', $user->id);
            $role = 'driver';
        } else {
            $query->where('rider_id', $user->id);
            $role = 'rider';
        }

        $summary = [
            'total' => (clone $query)->sum('individual_amount'),
            'settled' => (clone $query)->where('payment_status', 'settled')->sum('individual_amount'),
            'outstanding' => (clone $query)->where('payment_status', 'pending')->sum('individual_amount'),
        ];
        $entries = $query->latest()->get();

        return view('fare-ledger.index', compact('entries', 'month', 'role', 'summary', 'user'));
    }

    public function settle(Request $request, FareLedger $fareLedger, SqliteImmediateTransaction $transaction)
    {
        $validated = $request->validate(['payment_method' => ['required', 'in:cash,bkash,nagad']]);
        $userId = $request->user()->id;

        $transaction->run(function () use ($fareLedger, $validated, $userId): void {
            $entry = FareLedger::query()->findOrFail($fareLedger->id);
            abort_unless(in_array($userId, [$entry->owed_by_user_id, $entry->owed_to_user_id], true), 403);
            abort_unless($entry->payment_status === 'pending', 409, 'This fare has already been settled.');

            $entry->update([
                'payment_status' => 'settled',
                'payment_method' => $validated['payment_method'],
                'settled_by_user_id' => $userId,
                'settled_at' => now(),
            ]);
        });

        return back()->with('success', 'Settlement recorded manually. No external wallet payment was processed.');
    }
}