<?php

/**
 * Service: FavoriteRouteService (Module M1-1)
 *
 * What this file does:
 * Contains all business logic for saving favorite routes, performing one-click
 * ride searches from a saved route, and executing quick bookings.
 *
 * Why it exists:
 * Keeps business rules (like atomic seat decrement and fare calculation) out of
 * `FavoriteRouteController` so the code is modular, testable, and reusable.
 *
 * How it connects with other modules:
 * - Called by `FavoriteRouteController` (M1-1).
 * - Uses `FavoriteRoute` and `QuickBooking` models (M1-1).
 * - Collaborates with `RideSearchService` and `Ride` (M1-5) for one-click search
 *   and seat reservation.
 */

namespace App\Services;

use App\Models\FavoriteRoute;
use App\Models\QuickBooking;
use App\Models\Ride;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FavoriteRouteService
{
    public function __construct(
        private readonly RideSearchService $rideSearchService
    ) {}

    /**
     * Get all favorite routes belonging to a specific user.
     */
    public function getUserRoutes(int $userId): Collection
    {
        return FavoriteRoute::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Save a new favorite route for a user.
     */
    public function createRoute(array $data): FavoriteRoute
    {
        return FavoriteRoute::create([
            'user_id'          => $data['user_id'] ?? 1,
            'label'            => $data['label'],
            'pickup_point'     => $data['pickup_point'],
            'destination'      => $data['destination'],
            'preferred_time'   => $data['preferred_time'] ?? null,
            'preferred_gender' => $data['preferred_gender'] ?? 'any',
            'default_seats'    => $data['default_seats'] ?? 1,
        ]);
    }

    /**
     * Update an existing favorite route.
     */
    public function updateRoute(FavoriteRoute $route, array $data): FavoriteRoute
    {
        $route->update([
            'label'            => $data['label'],
            'pickup_point'     => $data['pickup_point'],
            'destination'      => $data['destination'],
            'preferred_time'   => $data['preferred_time'] ?? $route->preferred_time,
            'preferred_gender' => $data['preferred_gender'] ?? $route->preferred_gender,
            'default_seats'    => $data['default_seats'] ?? $route->default_seats,
        ]);

        return $route->fresh();
    }

    /**
     * Delete a favorite route.
     */
    public function deleteRoute(FavoriteRoute $route): void
    {
        $route->delete();
    }

    /**
     * Perform a one-click ride search using a saved FavoriteRoute's preferences.
     */
    public function oneClickSearch(FavoriteRoute $route, ?string $date = null): Collection
    {
        $filters = [
            'pickup_point'      => $route->pickup_point,
            'destination'       => $route->destination,
            'min_seats'         => $route->default_seats,
            'gender_preference' => $route->preferred_gender,
        ];

        if ($date !== null) {
            $filters['date'] = $date;
        }

        if (!empty($route->preferred_time)) {
            $filters['time'] = substr((string) $route->preferred_time, 0, 5);
        }

        return $this->rideSearchService->search($filters);
    }

    /**
     * Book seats on a ride inside a database transaction to prevent overbooking.
     */
    public function quickBook(array $data): QuickBooking
    {
        return DB::transaction(function () use ($data) {
            $ride = Ride::with(['originPoint', 'destinationPoint'])->lockForUpdate()->findOrFail($data['ride_id']);

            if ($ride->status !== 'open') {
                throw new InvalidArgumentException('This ride is not open for booking.');
            }

            if ($ride->departure_time->isPast()) {
                throw new InvalidArgumentException('Cannot book a ride that has already departed.');
            }

            $seatsRequested = (int) $data['seats_booked'];
            if ($ride->available_seats < $seatsRequested) {
                throw new InvalidArgumentException("Only {$ride->available_seats} seat(s) remaining on this ride.");
            }

            // Deduct seats from the ride and mark full if 0 remain
            $ride->decrement('available_seats', $seatsRequested);
            if ($ride->fresh()->available_seats <= 0) {
                $ride->update(['status' => 'full']);
            }

            $perSeat = $ride->currentPerSeatCost($seatsRequested);
            $totalFare = round($perSeat * $seatsRequested, 2);

            $booking = QuickBooking::create([
                'user_id'           => $data['user_id'] ?? 1,
                'ride_id'           => $ride->id,
                'favorite_route_id' => $data['favorite_route_id'] ?? null,
                'seats_booked'      => $seatsRequested,
                'total_fare'        => $totalFare,
                'pickup_stop'       => $data['pickup_stop'] ?? $ride->pickup_point,
                'status'            => 'confirmed',
            ]);

            return $booking->load(['ride.originPoint', 'ride.destinationPoint', 'favoriteRoute']);
        });
    }

    /**
     * Get all quick bookings made by a user.
     */
    public function getUserBookings(int $userId): Collection
    {
        return QuickBooking::with(['ride.originPoint', 'ride.destinationPoint', 'favoriteRoute'])
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get();
    }
}
