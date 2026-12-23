<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\FareLedger;
use App\Services\FareLedgerService;
use App\Services\SqliteImmediateTransaction;
use Illuminate\Http\Request;

class BookingPaymentController extends Controller
{
    public function create(Request $request, Booking $booking, FareLedgerService $fareLedgerService)
    {
        $user = $request->user();
        abort_unless($booking->rider_id === $user->id, 403, 'Only the booking passenger can access the payment page.');

        if (!in_array($booking->status, ['confirmed', 'completed'], true)) {
            return redirect()->route('bookings.index')
                ->with('error', 'Fare payment opens once the driver accepts your booking or the trip completes.');
        }

        $booking->load([
            'ride.originPoint',
            'ride.destinationPoint',
            'ride.driver.paymentMethod',
            'ride.vehicle',
            'pickupPoint',
            'fareLedger',
        ]);

        $ledger = $fareLedgerService->ensureForBooking($booking);
        $booking->setRelation('fareLedger', $ledger);

        if ($ledger->payment_status === 'settled') {
            return redirect()->route('bookings.receipt', $booking)
                ->with('success', 'This trip fare has already been paid. Here is your receipt.');
        }

        $driver = $booking->ride->driver;
        $driverPaymentMethod = $driver->paymentMethod;
        $payableAmount = (float) $ledger->individual_amount;

        return view('bookings.pay', compact(
            'booking',
            'driver',
            'driverPaymentMethod',
            'payableAmount',
            'user'
        ));
    }

    public function store(
        Request $request,
        Booking $booking,
        FareLedgerService $fareLedgerService,
        SqliteImmediateTransaction $transaction
    ) {
        $user = $request->user();
        abort_unless($booking->rider_id === $user->id, 403, 'Only the booking passenger can submit payment.');

        if (!in_array($booking->status, ['confirmed', 'completed'], true)) {
            return redirect()->route('bookings.index')
                ->with('error', 'Fare payment opens once the driver accepts your booking or the trip completes.');
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,bkash,nagad'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'sender_phone' => ['nullable', 'string', 'max:32'],
        ]);

        $booking->loadMissing('ride', 'fareLedger');
        $fareLedgerService->ensureForBooking($booking);

        $isDigital = in_array($validated['payment_method'], ['bkash', 'nagad'], true);

        $transaction->run(function () use ($booking, $validated, $user, $isDigital): void {
            $entry = FareLedger::query()->where('booking_id', $booking->id)->firstOrFail();
            abort_unless($entry->owed_by_user_id === $user->id, 403);
            abort_unless($entry->payment_status === 'pending', 409, 'This fare has already been settled.');

            $entry->update([
                'payment_status' => 'settled',
                'payment_method' => $validated['payment_method'],
                'payment_reference' => $isDigital ? ($validated['payment_reference'] ?? null) : null,
                'sender_phone' => $isDigital ? ($validated['sender_phone'] ?? null) : null,
                'settled_by_user_id' => $user->id,
                'settled_at' => now(),
            ]);
        });

        $methodLabel = match ($validated['payment_method']) {
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            default => 'Cash on Hand',
        };

        return redirect()->route('bookings.receipt', $booking)
            ->with('success', "Fare payment confirmed via {$methodLabel}. Your receipt is ready.");
    }

    public function receipt(Request $request, Booking $booking)
    {
        $user = $request->user();
        $booking->load([
            'ride.originPoint',
            'ride.destinationPoint',
            'ride.driver.paymentMethod',
            'ride.vehicle',
            'rider',
            'pickupPoint',
            'fareLedger.settledBy',
        ]);

        abort_unless(
            $booking->rider_id === $user->id || $booking->ride->driver_id === $user->id,
            403,
            'Only trip participants can view this payment receipt.'
        );

        $ledger = $booking->fareLedger;
        if (!$ledger || $ledger->payment_status !== 'settled') {
            if ($booking->rider_id === $user->id && in_array($booking->status, ['confirmed', 'completed'], true)) {
                return redirect()->route('bookings.pay', $booking)
                    ->with('error', 'Please complete your fare payment first to view the receipt.');
            }

            return redirect()->route('bookings.index')
                ->with('error', 'No settled payment receipt is available for this booking yet.');
        }

        $driver = $booking->ride->driver;
        $rider = $booking->rider;

        return view('bookings.receipt', compact(
            'booking',
            'ledger',
            'driver',
            'rider',
            'user'
        ));
    }
}
