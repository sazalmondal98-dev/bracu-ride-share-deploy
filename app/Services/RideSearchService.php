<?php

namespace App\Services;

use App\Models\Ride;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RideSearchService
{
    /**
     * Search upcoming available rides using optional criteria and filters.
     */
    public function search(array $filters): Collection
    {
        $query = Ride::upcomingAvailable();

        // Filter by pickup point (matches originPoint name, area, or landmark)
        if (!empty($filters['pickup_point'])) {
            $needle = '%' . strtolower(trim($filters['pickup_point'])) . '%';
            $query->where(function (Builder $rideQuery) use ($needle) {
                $rideQuery->whereHas('originPoint', function (Builder $pointQuery) use ($needle) {
                    $pointQuery->whereRaw('LOWER(name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(area) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(landmark, "")) LIKE ?', [$needle]);
                })->orWhereHas('stops.pickupPoint', function (Builder $pointQuery) use ($needle) {
                    $pointQuery->whereRaw('LOWER(name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(area) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(landmark, "")) LIKE ?', [$needle]);
                });
            });
        }

        // Filter by destination (matches destinationPoint name, area, or landmark)
        if (!empty($filters['destination'])) {
            $needle = '%' . strtolower(trim($filters['destination'])) . '%';
            $query->whereHas('destinationPoint', function (Builder $q) use ($needle) {
                $q->whereRaw('LOWER(name) LIKE ?', [$needle])
                  ->orWhereRaw('LOWER(area) LIKE ?', [$needle])
                  ->orWhereRaw('LOWER(COALESCE(landmark, "")) LIKE ?', [$needle]);
            });
        }

        // Filter by exact ride date (YYYY-MM-DD)
        if (!empty($filters['date'])) {
            $query->whereDate('departure_time', $filters['date']);
        }

        // Filter by minimum available seats
        if (!empty($filters['min_seats'])) {
            $query->where('available_seats', '>=', (int) $filters['min_seats']);
        }

        // Filter by gender preference ('any' allows all rides)
        if (!empty($filters['gender_preference']) && $filters['gender_preference'] !== 'any') {
            $gender = $filters['gender_preference'];
            $query->where(function (Builder $q) use ($gender) {
                $q->where('same_gender_only', false)
                  ->orWhereHas('driver', fn (Builder $dq) => $dq->where('gender', $gender));
            });
        }

        $rides = $query
            ->with('stops.pickupPoint')
            ->orderBy('departure_time')
            ->get();

        // Filter by departure time window (+/- 2 hours around requested time)
        if (!empty($filters['time'])) {
            $requested = Carbon::createFromFormat('H:i', $filters['time']);
            $requestedMinutes = $requested->hour * 60 + $requested->minute;

            $rides = $rides->filter(function (Ride $ride) use ($requestedMinutes) {
                $depMinutes = $ride->departure_time->hour * 60 + $ride->departure_time->minute;
                return abs($depMinutes - $requestedMinutes) <= 120;
            })->values();
        }

        // Filter by maximum price per seat
        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $maxPrice = (float) $filters['max_price'];
            $rides = $rides->filter(fn (Ride $ride) => $ride->price_per_seat <= $maxPrice)->values();
        }

        // Filter by minimum driver rating
        if (isset($filters['min_rating']) && $filters['min_rating'] !== '') {
            $minRating = (float) $filters['min_rating'];
            $rides = $rides->filter(fn (Ride $ride) => $ride->driver_rating >= $minRating)->values();
        }

        return $this->prioritizeTrustedDrivers($rides);
    }

    /**
     * List all upcoming rides that have available seats.
     */
    public function getUpcomingRides(): Collection
    {
        return $this->prioritizeTrustedDrivers(
            Ride::upcomingAvailable()
                ->with('stops.pickupPoint')
                ->orderBy('departure_time')
                ->get()
        );
    }

    /**
     * Find a single ride by ID.
     */
    public function getRideById(int $id): Ride
    {
        return Ride::with(['driver', 'originPoint', 'destinationPoint'])->findOrFail($id);
    }

    private function prioritizeTrustedDrivers(Collection $rides): Collection
    {
        return $rides->sort(function (Ride $firstRide, Ride $secondRide): int {
            $verifiedComparison = (int) $secondRide->driver->isTrustedVerified()
                <=> (int) $firstRide->driver->isTrustedVerified();
            if ($verifiedComparison !== 0) {
                return $verifiedComparison;
            }

            $trustScoreComparison = (float) $secondRide->driver->trust_score
                <=> (float) $firstRide->driver->trust_score;
            if ($trustScoreComparison !== 0) {
                return $trustScoreComparison;
            }

            return $firstRide->departure_time->timestamp <=> $secondRide->departure_time->timestamp;
        })->values();
    }
}
