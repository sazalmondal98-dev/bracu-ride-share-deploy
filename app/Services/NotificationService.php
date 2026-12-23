<?php

/**
 * Service: NotificationService (Module 2 Feature 5)
 *
 * Manages in-system disappearing notifications for new requests, acceptances,
 * declines, cancellations, ride changes, and departure reminders.
 */

namespace App\Services;

use App\Models\Booking;
use App\Models\Ride;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class NotificationService
{
    public function notifyNewRequest(Booking $booking, bool $isTrustedPeer = false): void
    {
        $booking->loadMissing(['ride.originPoint', 'ride.destinationPoint', 'rider']);
        $ride = $booking->ride;
        $priorityPrefix = $isTrustedPeer ? '[Trusted Buddy/Squad Priority] ' : '';

        SystemNotification::notify(
            $ride->driver_id,
            $priorityPrefix . 'New Ride Request',
            "{$booking->rider->name} requested {$booking->seats_booked} seat(s) on your ride ({$ride->originPoint->name} → {$ride->destinationPoint->name}) departing " . $ride->departure_time->format('d M, h:i A') . '.',
            $isTrustedPeer ? 'success' : 'info',
            'request',
            $ride->id,
            true,
            7
        );
    }

    public function notifyBookingStatusChange(Booking $booking, string $newStatus, User $actor): void
    {
        $booking->loadMissing(['ride.originPoint', 'ride.destinationPoint', 'ride.driver', 'rider']);
        $ride = $booking->ride;
        $routeText = "{$ride->originPoint->name} → {$ride->destinationPoint->name}";
        $targetUserId = $actor->id === $ride->driver_id ? $booking->rider_id : $ride->driver_id;

        [$title, $message, $type, $category] = match ($newStatus) {
            'confirmed' => [
                'Ride Request Accepted',
                "{$ride->driver->name} accepted your seat request for {$routeText} (" . $ride->departure_time->format('d M, h:i A') . ').',
                'success',
                'acceptance',
            ],
            'declined' => [
                'Ride Request Declined',
                "{$ride->driver->name} declined your seat request for {$routeText}. You can search for another available ride.",
                'warning',
                'decline',
            ],
            'cancelled' => [
                'Booking Cancelled',
                "{$actor->name} cancelled Booking #{$booking->id} for {$routeText} (" . $ride->departure_time->format('d M, h:i A') . ').',
                'danger',
                'cancellation',
            ],
            'completed' => [
                'Trip Completed',
                "Your trip on {$routeText} has been marked completed. Thank you for sharing a non-profit ride!",
                'success',
                'general',
            ],
            default => [
                'Booking Status Updated',
                "Booking #{$booking->id} ({$routeText}) is now " . strtoupper($newStatus) . '.',
                'info',
                'general',
            ],
        };

        SystemNotification::notify(
            $targetUserId,
            $title,
            $message,
            $type,
            $category,
            $ride->id,
            true,
            7
        );
    }

    /**
     * Immediately notify all confirmed (and pending) riders when a driver edits a ride.
     */
    public function notifyRideChanged(Ride $ride, string $changeSummary): int
    {
        $ride->loadMissing(['originPoint', 'destinationPoint', 'driver']);
        $routeText = "{$ride->originPoint->name} → {$ride->destinationPoint->name}";

        $affectedBookings = $ride->bookings()
            ->whereIn('status', ['confirmed', 'pending'])
            ->get();

        $notified = 0;
        foreach ($affectedBookings as $booking) {
            $statusLabel = $booking->status === 'confirmed' ? 'Confirmed Ride Updated' : 'Requested Ride Updated';
            SystemNotification::notify(
                $booking->rider_id,
                $statusLabel,
                "Driver {$ride->driver->name} updated the ride ({$routeText}): {$changeSummary}. New departure: " . $ride->departure_time->format('d M Y, h:i A') . '.',
                'warning',
                'ride_change',
                $ride->id,
                true,
                9
            );
            $notified++;
        }

        return $notified;
    }

    /**
     * Immediately notify all confirmed (and pending) riders when a driver cancels a ride.
     */
    public function notifyRideCancelled(Ride $ride, ?string $reason = null): int
    {
        $ride->loadMissing(['originPoint', 'destinationPoint', 'driver']);
        $routeText = "{$ride->originPoint->name} → {$ride->destinationPoint->name}";
        $reasonSuffix = $reason ? " Reason: {$reason}" : '';

        $affectedBookings = $ride->bookings()
            ->whereIn('status', ['confirmed', 'pending'])
            ->get();

        $notified = 0;
        foreach ($affectedBookings as $booking) {
            $booking->update(['status' => 'cancelled']);

            SystemNotification::notify(
                $booking->rider_id,
                'Ride Cancelled by Driver',
                "URGENT: Driver {$ride->driver->name} cancelled the ride ({$routeText}, " . $ride->departure_time->format('d M Y, h:i A') . ").{$reasonSuffix} Please book an alternative ride so you are not left waiting.",
                'danger',
                'cancellation',
                $ride->id,
                true,
                10
            );
            $notified++;
        }

        return $notified;
    }

    /**
     * Automatically generate disappearing departure reminders for upcoming rides within 24 hours.
     * Idempotent per user and ride so duplicates are never created.
     */
    public function dispatchDepartureRemindersForUser(User $user): int
    {
        if ($user->isAdmin()) {
            return 0;
        }

        $windowStart = now();
        $windowEnd = now()->addHours(24);
        $createdCount = 0;

        if ($user->isDriver()) {
            $upcomingRides = Ride::with(['originPoint', 'destinationPoint'])
                ->where('driver_id', $user->id)
                ->whereIn('status', ['open', 'full'])
                ->whereBetween('departure_time', [$windowStart, $windowEnd])
                ->get();

            foreach ($upcomingRides as $ride) {
                $alreadySent = SystemNotification::where('user_id', $user->id)
                    ->where('category', 'departure_reminder')
                    ->where('ride_id', $ride->id)
                    ->exists();

                if (!$alreadySent) {
                    $confirmedCount = $ride->bookings()->where('status', 'confirmed')->count();
                    SystemNotification::notify(
                        $user->id,
                        'Upcoming Ride Departure Reminder',
                        "Your ride ({$ride->originPoint->name} → {$ride->destinationPoint->name}) departs at " . $ride->departure_time->format('h:i A, d M') . " with {$confirmedCount} confirmed rider(s).",
                        'info',
                        'departure_reminder',
                        $ride->id,
                        true,
                        8,
                        720
                    );
                    $createdCount++;
                }
            }
        } else {
            $confirmedBookings = Booking::with(['ride.originPoint', 'ride.destinationPoint', 'ride.driver', 'ride.vehicle'])
                ->where('rider_id', $user->id)
                ->where('status', 'confirmed')
                ->whereHas('ride', function ($q) use ($windowStart, $windowEnd) {
                    $q->whereIn('status', ['open', 'full'])
                        ->whereBetween('departure_time', [$windowStart, $windowEnd]);
                })
                ->get();

            foreach ($confirmedBookings as $booking) {
                $ride = $booking->ride;
                $alreadySent = SystemNotification::where('user_id', $user->id)
                    ->where('category', 'departure_reminder')
                    ->where('ride_id', $ride->id)
                    ->exists();

                if (!$alreadySent) {
                    SystemNotification::notify(
                        $user->id,
                        'Departure Reminder: Confirmed Ride',
                        "Reminder: Your ride from {$ride->originPoint->name} to {$ride->destinationPoint->name} with {$ride->driver->name} (Plate: {$ride->vehicle_plate}) departs at " . $ride->departure_time->format('h:i A, d M') . '.',
                        'info',
                        'departure_reminder',
                        $ride->id,
                        true,
                        8,
                        720
                    );
                    $createdCount++;
                }
            }
        }

        return $createdCount;
    }

    public function dispatchDepartureRemindersForAllUsers(): int
    {
        $createdCount = 0;

        User::query()
            ->where('role', '!=', 'admin')
            ->chunkById(100, function (Collection $users) use (&$createdCount): void {
                foreach ($users as $user) {
                    $createdCount += $this->dispatchDepartureRemindersForUser($user);
                }
            });

        return $createdCount;
    }
}
