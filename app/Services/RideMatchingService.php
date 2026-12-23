<?php

namespace App\Services;

use App\Models\Ride;
use App\Models\RideMatchLog;
use App\Models\PickupPoint;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class RideMatchingService
{
    /**
     * Find and rank the best matching upcoming rides for a commuter's request.
     *
     * @return array{matches: Collection, log: RideMatchLog}
     */
    public function findBestMatches(array $criteria): array
    {
        $seatsNeeded = (int) ($criteria['seats_needed'] ?? 1);
        $destinationNeedle = '%' . strtolower(trim($criteria['destination'])) . '%';
        $pickupTerms = collect([$criteria['pickup_point']])
            ->merge($criteria['nearby_areas'] ?? [])
            ->map(fn ($term) => trim((string) $term))
            ->filter()
            ->unique()
            ->values();

        $requestedPoints = PickupPoint::query()
            ->where(function (Builder $query) use ($pickupTerms): void {
                foreach ($pickupTerms as $term) {
                    $needle = '%' . strtolower($term) . '%';
                    $query->orWhere(function (Builder $pointQuery) use ($needle): void {
                        $pointQuery->whereRaw('LOWER(name) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(area) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(COALESCE(landmark, "")) LIKE ?', [$needle]);
                    });
                }
            })
            ->get(['id', 'name', 'area']);
        $requestedPointIds = $requestedPoints->modelKeys();
        $requestedAreas = $requestedPoints->pluck('area')->filter()->unique()->values()->all();
        $criteria['requested_pickup_points'] = $requestedPoints
            ->map(fn (PickupPoint $point): array => [
                'id' => (int) $point->id,
                'name' => $point->name,
                'area' => $point->area,
            ])
            ->all();
        $criteria['requested_pickup_areas'] = $requestedAreas;

        $query = Ride::upcomingAvailable()
            ->with('stops.pickupPoint')
            ->whereDate('departure_time', $criteria['date'])
            ->whereHas('destinationPoint', function (Builder $q) use ($destinationNeedle) {
                $q->whereRaw('LOWER(name) LIKE ?', [$destinationNeedle])
                  ->orWhereRaw('LOWER(area) LIKE ?', [$destinationNeedle]);
            })
            ->where('available_seats', '>=', $seatsNeeded)
            ->where(function (Builder $rideQuery) use ($requestedPointIds, $requestedAreas): void {
                if ($requestedPointIds === [] && $requestedAreas === []) {
                    $rideQuery->whereRaw('1 = 0');

                    return;
                }

                if ($requestedPointIds !== []) {
                    $rideQuery->whereHas('originPoint', fn (Builder $pointQuery) => $pointQuery->whereIn('pickup_points.id', $requestedPointIds))
                        ->orWhereHas('stops.pickupPoint', fn (Builder $pointQuery) => $pointQuery->whereIn('pickup_points.id', $requestedPointIds));
                }

                if ($requestedAreas !== []) {
                    $rideQuery->orWhereHas('originPoint', fn (Builder $pointQuery) => $pointQuery->whereIn('pickup_points.area', $requestedAreas))
                        ->orWhereHas('stops.pickupPoint', fn (Builder $pointQuery) => $pointQuery->whereIn('pickup_points.area', $requestedAreas));
                }
            });

        if (!empty($criteria['gender_preference']) && $criteria['gender_preference'] !== 'any') {
            $gender = $criteria['gender_preference'];
            $query->where(function (Builder $q) use ($gender) {
                $q->where('same_gender_only', false)
                  ->orWhereHas('driver', fn (Builder $dq) => $dq->where('gender', $gender));
            });
        }

        $candidates = $query->get();

        // Score every candidate ride and sort highest score first
        $ranked = $candidates->map(function (Ride $ride) use ($criteria) {
            $breakdown = $this->calculateScoreBreakdown($ride, $criteria);
            $totalScore = round(array_sum($breakdown), 2);

            return [
                'ride'            => $ride,
                'match_score'     => $totalScore,
                'score_breakdown' => $breakdown,
            ];
        })->sort(function (array $first, array $second): int {
            $scoreComparison = (float) $second['match_score'] <=> (float) $first['match_score'];
            if ($scoreComparison !== 0) {
                return $scoreComparison;
            }

            $verifiedComparison = (int) $second['ride']->driver->isTrustedVerified()
                <=> (int) $first['ride']->driver->isTrustedVerified();
            if ($verifiedComparison !== 0) {
                return $verifiedComparison;
            }

            $trustScoreComparison = (float) $second['ride']->driver->trust_score
                <=> (float) $first['ride']->driver->trust_score;
            if ($trustScoreComparison !== 0) {
                return $trustScoreComparison;
            }

            return $first['ride']->departure_time->timestamp <=> $second['ride']->departure_time->timestamp;
        })->values();

        // Log the matching attempt
        $topMatch = $ranked->first();
        $log = RideMatchLog::create([
            'user_id'        => $criteria['user_id'] ?? null,
            'pickup_point'   => $criteria['pickup_point'],
            'destination'    => $criteria['destination'],
            'preferred_date' => $criteria['date'],
            'preferred_time' => $criteria['time'],
            'top_ride_id'    => $topMatch['ride']->id ?? null,
            'top_score'      => $topMatch['match_score'] ?? null,
            'results_count'  => $ranked->count(),
        ]);

        return [
            'matches' => $ranked,
            'log'     => $log,
        ];
    }

    /**
     * Calculate the 5-factor match score breakdown for one ride.
     */
    public function calculateScoreBreakdown(Ride $ride, array $criteria): array
    {
        $requestedPickup = strtolower(trim($criteria['pickup_point']));
        $ridePickupPoints = collect([$ride->originPoint])
            ->merge($ride->stops->pluck('pickupPoint'))
            ->filter();
        $requestedPickupPoints = collect($criteria['requested_pickup_points'] ?? []);
        $rideAreas = $ridePickupPoints
            ->pluck('area')
            ->map(fn ($area) => strtolower(trim((string) $area)))
            ->filter()
            ->unique();
        $requestedAreas = collect($criteria['requested_pickup_areas'] ?? $criteria['nearby_areas'] ?? [])
            ->map(fn ($area) => strtolower(trim((string) $area)))
            ->filter()
            ->unique();

        // 1. Pickup Stop Match (max 35 pts)
        $pickupScore = 0.0;
        foreach ($ridePickupPoints as $ridePickupPoint) {
            foreach ($requestedPickupPoints as $requestedPoint) {
                $requestedName = strtolower(trim($requestedPoint['name']));
                $rideName = strtolower(trim($ridePickupPoint->name));
                if ($requestedName === $rideName) {
                    $pickupScore = 35.0;
                    break 2;
                }

                if (str_contains($rideName, $requestedName) || str_contains($requestedName, $rideName)) {
                    $pickupScore = max($pickupScore, 22.0);
                }
            }
        }

        if ($pickupScore === 0.0 && $requestedPickupPoints->isEmpty()) {
            $ridePointNames = $ridePickupPoints->pluck('name')->map(fn ($name) => strtolower(trim($name)));
            foreach ($ridePointNames as $rideName) {
                if ($rideName === $requestedPickup) {
                    $pickupScore = 35.0;
                    break;
                }

                if (str_contains($rideName, $requestedPickup) || str_contains($requestedPickup, $rideName)) {
                    $pickupScore = max($pickupScore, 22.0);
                }
            }
        }

        // 2. Nearby Area Match (max 20 pts)
        $nearbyScore = 0.0;
        if ($rideAreas->contains($requestedPickup)) {
            $nearbyScore = 20.0;
        } elseif ($requestedAreas->isNotEmpty() && $rideAreas->intersect($requestedAreas)->isNotEmpty()) {
            $nearbyScore = 20.0;
        }

        // 3. Time Difference (max 20 pts; loses 1 pt every 6 minutes, 0 after 120 mins)
        $requestedTime = Carbon::createFromFormat('H:i', $criteria['time']);
        $requestedMinutes = $requestedTime->hour * 60 + $requestedTime->minute;
        $departureMinutes = $ride->departure_time->hour * 60 + $ride->departure_time->minute;
        $diffMinutes = abs($requestedMinutes - $departureMinutes);
        $timeScore = round(max(0.0, 20.0 - ($diffMinutes / 6.0)), 2);

        // 4. Driver Rating (max 15 pts)
        $ratingScore = round((min(5.0, max(0.0, (float) $ride->driver_rating)) / 5.0) * 15.0, 2);

        // 5. Seats Remaining (max 10 pts; 2.5 pts per available seat, capped at 10)
        $seatsScore = round(min(10.0, $ride->available_seats * 2.5), 2);

        return [
            'pickup_stop_match' => $pickupScore,
            'nearby_area_match' => $nearbyScore,
            'time_difference'   => $timeScore,
            'driver_rating'     => $ratingScore,
            'seats_remaining'   => $seatsScore,
        ];
    }

    /**
     * Retrieve recent match logs (optionally filtered by user).
     */
    public function getMatchHistory(?int $userId = null): EloquentCollection
    {
        $query = RideMatchLog::with(['topRide.originPoint', 'topRide.destinationPoint'])
            ->orderByDesc('created_at')
            ->limit(20);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        return $query->get();
    }
}
