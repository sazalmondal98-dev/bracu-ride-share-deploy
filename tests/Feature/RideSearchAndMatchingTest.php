<?php

namespace Tests\Feature;

use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\RideStop;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\RideMatchingService;
use App\Services\RideSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RideSearchAndMatchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_intermediate_pickups_and_prioritizes_trusted_drivers(): void
    {
        $lowTrustDriver = $this->makeUser('driver', ['name' => 'Low Trust Driver']);
        $trustedDriver = $this->makeUser('driver', [
            'name' => 'Trusted Driver',
            'trust_score' => 95,
            'is_verified_trusted' => true,
        ]);
        $otherDriver = $this->makeUser('driver', ['name' => 'Other Driver']);
        $lowTrustVehicle = $this->makeVehicle($lowTrustDriver, 'LOW-1');
        $trustedVehicle = $this->makeVehicle($trustedDriver, 'HIGH-1');
        $otherVehicle = $this->makeVehicle($otherDriver, 'OTHER-1');

        $origin = PickupPoint::create(['name' => 'South Origin', 'area' => 'South']);
        $pickupStop = PickupPoint::create(['name' => 'Central Stop', 'area' => 'Central']);
        $destination = PickupPoint::create(['name' => 'Campus Gate', 'area' => 'Campus']);

        $lowTrustRide = $this->makeRide($lowTrustDriver, $lowTrustVehicle, $origin, $destination, now()->addHours(2));
        $trustedRide = $this->makeRide($trustedDriver, $trustedVehicle, $origin, $destination, now()->addHours(4));
        $this->makeRide($otherDriver, $otherVehicle, $origin, $destination, now()->addHour());
        RideStop::create(['ride_id' => $lowTrustRide->id, 'pickup_point_id' => $pickupStop->id, 'stop_order' => 1]);
        RideStop::create(['ride_id' => $trustedRide->id, 'pickup_point_id' => $pickupStop->id, 'stop_order' => 1]);

        $rides = app(RideSearchService::class)->search(['pickup_point' => 'Central Stop']);

        $this->assertSame([$trustedRide->id, $lowTrustRide->id], $rides->pluck('id')->all());
        $this->assertCount(0, app(RideSearchService::class)->search(['pickup_point' => 'No Such Stop']));
    }

    public function test_matching_uses_stop_area_candidates_but_keeps_exact_stop_score_ahead_of_trust(): void
    {
        $lowerTrustDriver = $this->makeUser('driver', ['trust_score' => 50]);
        $verifiedDriver = $this->makeUser('driver', [
            'trust_score' => 99,
            'is_verified_trusted' => true,
        ]);
        $lowerTrustVehicle = $this->makeVehicle($lowerTrustDriver, 'MATCH-1');
        $verifiedVehicle = $this->makeVehicle($verifiedDriver, 'MATCH-2');

        $southOrigin = PickupPoint::create(['name' => 'South Origin', 'area' => 'South']);
        $requestedStop = PickupPoint::create(['name' => 'Central Station', 'area' => 'North']);
        $sameAreaStop = PickupPoint::create(['name' => 'North Market', 'area' => 'North']);
        $destination = PickupPoint::create(['name' => 'Campus Gate', 'area' => 'Campus']);
        $departure = now()->addDay()->setTime(9, 0);

        $exactStopRide = $this->makeRide($lowerTrustDriver, $lowerTrustVehicle, $southOrigin, $destination, $departure);
        $sameAreaRide = $this->makeRide($verifiedDriver, $verifiedVehicle, $southOrigin, $destination, $departure);
        RideStop::create(['ride_id' => $exactStopRide->id, 'pickup_point_id' => $requestedStop->id, 'stop_order' => 1]);
        RideStop::create(['ride_id' => $sameAreaRide->id, 'pickup_point_id' => $sameAreaStop->id, 'stop_order' => 1]);

        $result = app(RideMatchingService::class)->findBestMatches([
            'pickup_point' => 'Central Station',
            'destination' => 'Campus',
            'date' => $departure->toDateString(),
            'time' => '09:00',
            'seats_needed' => 1,
            'gender_preference' => 'any',
        ]);

        $this->assertSame(
            [$exactStopRide->id, $sameAreaRide->id],
            $result['matches']->pluck('ride.id')->all()
        );
        $this->assertSame(35.0, $result['matches']->first()['score_breakdown']['pickup_stop_match']);

        $noMatchResult = app(RideMatchingService::class)->findBestMatches([
            'pickup_point' => 'Unknown Pickup',
            'destination' => 'Campus',
            'date' => $departure->toDateString(),
            'time' => '09:00',
            'seats_needed' => 1,
            'gender_preference' => 'any',
        ]);
        $this->assertCount(0, $noMatchResult['matches']);
    }

    private function makeUser(string $role, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($role),
            'email' => $role . '-' . uniqid() . '@example.test',
            'student_id' => strtoupper($role) . '-' . uniqid(),
            'phone' => '01700000000',
            'gender' => 'other',
            'role' => $role,
            'driver_status' => $role === 'driver' ? 'approved' : 'not_applicable',
            'email_verified_at' => now(),
            'password' => 'password123',
        ], $overrides));
    }

    private function makeVehicle(User $driver, string $plate): Vehicle
    {
        return Vehicle::create([
            'user_id' => $driver->id,
            'type' => 'Sedan',
            'plate_number' => $plate,
            'seat_capacity' => 4,
            'color' => 'White',
        ]);
    }

    private function makeRide(
        User $driver,
        Vehicle $vehicle,
        PickupPoint $origin,
        PickupPoint $destination,
        \DateTimeInterface $departure
    ): Ride {
        return Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $origin->id,
            'destination_point_id' => $destination->id,
            'departure_time' => $departure,
            'total_seats' => 4,
            'available_seats' => 4,
            'distance_km' => 10,
            'fuel_efficiency_snapshot' => 12,
            'fuel_price_snapshot' => 135,
            'estimated_fuel_cost' => 100,
            'toll_cost' => 0,
            'total_non_profit_cost' => 100,
            'vehicle_summary' => 'White Sedan',
            'status' => 'open',
        ]);
    }
}
