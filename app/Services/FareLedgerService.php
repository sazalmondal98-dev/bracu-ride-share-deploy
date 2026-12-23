<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\FareLedger;
use App\Models\Ride;

class FareLedgerService
{
    public function ensureForBooking(Booking $booking): FareLedger
    {
        $booking->loadMissing('ride');
        $ride = $booking->ride;

        $totalSeats = max(
            1,
            (int) $ride->bookings()->whereIn('status', ['confirmed', 'completed'])->sum('seats_booked')
        );
        $totalFare = $ride->fare_method === 'driver_price'
            ? round((float) $ride->price_per_seat * $totalSeats, 2)
            : round((float) $ride->total_non_profit_cost, 2);

        $ledger = FareLedger::firstOrCreate(
            ['booking_id' => $booking->id],
            [
                'ride_id' => $ride->id,
                'driver_id' => $ride->driver_id,
                'rider_id' => $booking->rider_id,
                'total_fare' => $totalFare,
                'individual_amount' => $booking->netFareShare(),
                'owed_by_user_id' => $booking->rider_id,
                'owed_to_user_id' => $ride->driver_id,
                'payment_status' => 'pending',
            ]
        );

        if ($ledger->payment_status === 'pending' && (float) $ledger->individual_amount !== $booking->netFareShare()) {
            $ledger->update([
                'total_fare' => $totalFare,
                'individual_amount' => $booking->netFareShare(),
            ]);
        }

        return $ledger;
    }

    public function recordCompletedRide(Ride $ride): int
    {
        $bookings = $ride->bookings()->where('status', 'completed')->orderBy('id')->get();
        $totalSeats = (int) $bookings->sum('seats_booked');
        if ($totalSeats === 0) {
            return 0;
        }

        $totalFare = $ride->fare_method === 'driver_price'
            ? round((float) $ride->price_per_seat * $totalSeats, 2)
            : round((float) $ride->total_non_profit_cost, 2);
        $allocated = 0.0;
        $created = 0;

        foreach ($bookings as $index => $booking) {
            $isLast = $index === $bookings->count() - 1;
            $amount = $ride->fare_method === 'driver_price'
                ? round((float) $ride->price_per_seat * $booking->seats_booked, 2)
                : ($isLast
                    ? round($totalFare - $allocated, 2)
                    : round($totalFare * $booking->seats_booked / $totalSeats, 2));
            $allocated += $amount;
            $payableAmount = round(max(0.0, $amount - (float) $booking->loyalty_discount_amount), 2);

            $ledger = FareLedger::firstOrCreate(
                ['booking_id' => $booking->id],
                [
                    'ride_id' => $ride->id,
                    'driver_id' => $ride->driver_id,
                    'rider_id' => $booking->rider_id,
                    'total_fare' => $totalFare,
                    'individual_amount' => $payableAmount,
                    'owed_by_user_id' => $booking->rider_id,
                    'owed_to_user_id' => $ride->driver_id,
                    'payment_status' => 'pending',
                ]
            );
            $created += (int) $ledger->wasRecentlyCreated;
        }

        return $created;
    }
}