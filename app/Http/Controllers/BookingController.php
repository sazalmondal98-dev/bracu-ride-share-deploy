<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\CarpoolSquadService;
use App\Services\FareCalculatorService;
use App\Services\LoyaltyService;
use App\Services\NotificationService;
use App\Services\SqliteImmediateTransaction;
use App\Services\TrustScoreService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    /**
     * Unified view of Current (active) and Past bookings for both drivers and riders.
     * - M1-2: Contact details visible only when booking is active.
     * - M1-3: Preferred reimbursement details visible for confirmed/completed participants.
     * - M1-4: Ride requests from Trusted Buddies & Carpool Squad peers are prioritized first.
     */
    public function index(Request $request, CarpoolSquadService $squadService)
    {
        $user = $request->user();
        $trustedPeerIds = $squadService->getTrustedPeerUserIds($user);

        if ($user->isDriver()) {
            $allBookings = Booking::with([
                'ride.originPoint',
                'ride.destinationPoint',
                'ride.driver.paymentMethod',
                'ride.vehicle',
                'rider.paymentMethod',
                'pickupPoint',
                'ratings',
                'fareLedger',
            ])
                ->whereHas('ride', fn ($q) => $q->where('driver_id', $user->id))
                ->latest()
                ->get();
        } else {
            $allBookings = Booking::with([
                'ride.originPoint',
                'ride.destinationPoint',
                'ride.driver.paymentMethod',
                'ride.vehicle',
                'rider.paymentMethod',
                'pickupPoint',
                'ratings',
                'fareLedger',
            ])
                ->where('rider_id', $user->id)
                ->latest()
                ->get();
        }

        $currentBookings = $allBookings
            ->filter(fn ($b) => $b->isActive())
            ->sortBy(function ($b) use ($user, $trustedPeerIds) {
                $counterpartyId = $user->isDriver() ? $b->rider_id : $b->ride->driver_id;
                $priority = in_array($counterpartyId, $trustedPeerIds, true) ? 0 : 1;
                $statusRank = $b->status === 'pending' ? 0 : 1;

                return [$priority, $statusRank, -$b->id];
            })
            ->values();

        $pastBookings = $allBookings->filter(fn ($b) => !$b->isActive())->values();

        return view('bookings.index', compact('user', 'currentBookings', 'pastBookings', 'trustedPeerIds'));
    }

    public function updateStatus(
        Request $request,
        Booking $booking,
        FareCalculatorService $fareCalculator,
        SqliteImmediateTransaction $transaction,
        LoyaltyService $loyaltyService,
        TrustScoreService $trustScoreService,
        NotificationService $notificationService
    ) {
        $user = $request->user();
        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,declined,cancelled'],
        ]);
        $newStatus = $validated['status'];

        $updatedBooking = $transaction->run(function () use (
            $booking,
            $fareCalculator,
            $loyaltyService,
            $trustScoreService,
            $newStatus,
            $user
        ): Booking {
            $lockedBooking = Booking::query()->findOrFail($booking->id);
            $ride = $lockedBooking->ride()->with(['originPoint', 'destinationPoint'])->firstOrFail();
            $wasActive = $lockedBooking->isActive();

            if ($newStatus === 'cancelled') {
                abort_unless($lockedBooking->rider_id === $user->id, 403);
                abort_unless($wasActive, 409, 'Only active bookings can be cancelled.');
                abort_if(
                    $ride->departure_time->lte(now()->addMinutes(config('rides.cancellation_cutoff_minutes', 120))),
                    422,
                    'Bookings can no longer be cancelled this close to departure.'
                );
            } else {
                abort_unless($ride->driver_id === $user->id, 403, 'Only the ride driver can update this booking.');
                $allowedFrom = match ($newStatus) {
                    'confirmed', 'declined' => ['pending'],
                    default => [],
                };
                abort_unless(in_array($lockedBooking->status, $allowedFrom, true), 409, 'This booking cannot transition to the requested status.');
            }

            $lockedBooking->update(['status' => $newStatus]);

            if ($wasActive && in_array($newStatus, ['declined', 'cancelled'], true) && !in_array($ride->status, ['cancelled', 'completed'], true)) {
                $ride->available_seats = min($ride->total_seats, $ride->available_seats + $lockedBooking->seats_booked);
                $ride->status = $ride->available_seats > 0 ? 'open' : 'full';
                $ride->save();
            }

            if (in_array($newStatus, ['declined', 'cancelled'], true)) {
                $loyaltyService->refundRedeemedCashback($lockedBooking->fresh());
            }

            $fareCalculator->recalculateRideBookingShares($ride);
            $loyaltyService->syncDiscountsOnRide($ride);

            if ($newStatus === 'cancelled') {
                $trustScoreService->recalculateForUser($user->fresh(), 'booking_cancelled');
            }

            return $lockedBooking->fresh();
        });

        $notificationService->notifyBookingStatusChange($updatedBooking, $newStatus, $user);

        return back()->with('success', 'Booking status updated to ' . ucfirst($newStatus) . '.');
    }
}
