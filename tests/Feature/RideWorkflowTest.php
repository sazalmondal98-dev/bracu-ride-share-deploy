<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\RideStop;
use App\Models\RouteDistance;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\FareCalculatorService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RideWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_recurring_rides_generate_sunday_through_thursday_with_ordered_approved_stops(): void
    {
        [$driver, $origin, $firstStop, $secondStop, $campus] = $this->makeRoute();
        $start = Carbon::now()->next(Carbon::SUNDAY)->startOfDay();
        $end = $start->copy()->addDays(4);

        $this->actingAs($driver)->post(route('rides.store'), [
            'origin_point_id' => $origin->id,
            'destination_point_id' => $campus->id,
            'stop_point_ids' => [$firstStop->id, $secondStop->id],
            'schedule_mode' => 'recurring',
            'schedule_start_date' => $start->toDateString(),
            'schedule_end_date' => $end->toDateString(),
            'recurring_departure_time' => '08:15',
            'weekdays' => [0, 1, 2, 3, 4],
            'fare_method' => 'equal_split',
            'toll_cost' => 0,
        ])->assertRedirect(route('driver.dashboard'));

        $rides = Ride::with('stops')->orderBy('schedule_date')->get();
        $this->assertCount(5, $rides);
        $this->assertSame([0, 1, 2, 3, 4], $rides->map(fn (Ride $ride) => $ride->schedule_date->dayOfWeek)->all());
        $this->assertSame([
            $origin->id,
            $firstStop->id,
            $secondStop->id,
        ], $rides->first()->stops->pluck('pickup_point_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(4, $rides->first()->available_seats);
        $this->assertSame('equal_split', $rides->first()->fare_method);

        $duplicate = $rides->first()->getAttributes();
        unset($duplicate['id'], $duplicate['created_at'], $duplicate['updated_at']);
        try {
            Ride::create($duplicate);
            $this->fail('A duplicate schedule/date ride should violate its unique index.');
        } catch (QueryException) {
            $this->assertSame(5, Ride::count());
        }
    }

    public function test_driver_price_and_equal_split_are_calculated_as_selected(): void
    {
        [$driver, $origin, , , $campus] = $this->makeRoute();
        $this->actingAs($driver)->post(route('rides.store'), [
            'origin_point_id' => $origin->id,
            'destination_point_id' => $campus->id,
            'schedule_mode' => 'one_time',
            'departure_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'fare_method' => 'driver_price',
            'price_per_seat' => 42.50,
            'toll_cost' => 0,
        ])->assertRedirect(route('driver.dashboard'));

        $ride = Ride::firstOrFail();
        $this->assertSame('driver_price', $ride->fare_method);
        $this->assertSame(42.5, $ride->currentPerSeatCost(1));

        $ride->fare_method = 'equal_split';
        $ride->total_non_profit_cost = 100;
        $ride->save();
        $this->assertSame(100.0, $ride->currentPerSeatCost(1));

        $booking = Booking::create([
            'ride_id' => $ride->id,
            'rider_id' => $this->makeUser('rider')->id,
            'pickup_point_id' => $origin->id,
            'seats_booked' => 1,
            'distance_km' => 10,
            'calculated_fare_share' => 100,
            'status' => 'confirmed',
        ]);
        $ride->fare_method = 'driver_price';
        $ride->price_per_seat = 42.5;
        $ride->save();
        app(FareCalculatorService::class)->recalculateRideBookingShares($ride);
        $this->assertSame(42.5, (float) $booking->fresh()->calculated_fare_share);
    }

    public function test_empty_optional_stop_selectors_are_ignored_and_origin_is_rejected(): void
    {
        [$driver, $origin, , , $campus] = $this->makeRoute();
        $payload = [
            'origin_point_id' => $origin->id,
            'destination_point_id' => $campus->id,
            'stop_point_ids' => ['', null, ''],
            'schedule_mode' => 'one_time',
            'departure_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'fare_method' => 'equal_split',
            'toll_cost' => 0,
        ];

        $this->actingAs($driver)->post(route('rides.store'), $payload)
            ->assertRedirect(route('driver.dashboard'));
        $ride = Ride::firstOrFail();
        $this->assertSame([$origin->id], $ride->stops()->pluck('pickup_point_id')->map(fn ($id) => (int) $id)->all());

        $payload['departure_time'] = now()->addDays(2)->format('Y-m-d H:i:s');
        $payload['stop_point_ids'] = [$origin->id];
        $this->actingAs($driver)->post(route('rides.store'), $payload)
            ->assertSessionHasErrors('stop_point_ids');
        $this->assertSame(1, Ride::count());
    }

    public function test_ride_edit_without_stop_input_preserves_all_existing_stops_in_order(): void
    {
        [$driver, $ride, $origin, $firstStop, $secondStop] = $this->makeEditableRide();

        $this->actingAs($driver)->patch(route('rides.update', $ride), [
            'departure_time' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'toll_cost' => 0,
            'fare_method' => 'equal_split',
        ])->assertSessionHas('success');

        $this->assertSame([
            $origin->id,
            $firstStop->id,
            $secondStop->id,
        ], $ride->fresh()->stops()->pluck('pickup_point_id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_ride_edit_reorders_stops_and_ignores_empty_optional_values(): void
    {
        [$driver, $ride, $origin, $firstStop, $secondStop] = $this->makeEditableRide();

        $this->actingAs($driver)->patch(route('rides.update', $ride), [
            'departure_time' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'toll_cost' => 0,
            'fare_method' => 'equal_split',
            'stop_point_ids' => ['', $secondStop->id, null, $firstStop->id],
        ])->assertSessionHas('success');

        $this->assertSame([
            $origin->id,
            $secondStop->id,
            $firstStop->id,
        ], $ride->fresh()->stops()->pluck('pickup_point_id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_ride_edit_rejects_origin_as_stop_without_deleting_existing_stops(): void
    {
        [$driver, $ride, $origin, $firstStop, $secondStop] = $this->makeEditableRide();

        $this->actingAs($driver)->patch(route('rides.update', $ride), [
            'departure_time' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'toll_cost' => 0,
            'fare_method' => 'equal_split',
            'stop_point_ids' => [$origin->id],
        ])->assertSessionHasErrors('stop_point_ids');

        $this->assertSame([
            $origin->id,
            $firstStop->id,
            $secondStop->id,
        ], $ride->fresh()->stops()->pluck('pickup_point_id')->map(fn ($id) => (int) $id)->all());
    }

    private function makeRoute(): array
    {
        $driver = $this->makeUser('driver');
        Vehicle::create([
            'user_id' => $driver->id,
            'type' => 'Sedan',
            'plate_number' => 'ROUTE-' . $driver->id,
            'seat_capacity' => 4,
            'color' => 'Blue',
            'fuel_type' => 'octane',
            'fuel_efficiency_km_per_unit' => 12,
            'fuel_price_per_unit' => 135,
        ]);
        $origin = PickupPoint::create(['name' => 'Origin', 'area' => 'North']);
        $firstStop = PickupPoint::create(['name' => 'Stop 1', 'area' => 'Central']);
        $secondStop = PickupPoint::create(['name' => 'Stop 2', 'area' => 'South']);
        $campus = PickupPoint::create(['name' => 'Campus Gate', 'area' => 'Campus', 'is_campus_gate' => true]);
        RouteDistance::create([
            'from_point_id' => $origin->id,
            'to_point_id' => $campus->id,
            'distance_km' => 10,
            'default_toll_bdt' => 0,
        ]);

        return [$driver, $origin, $firstStop, $secondStop, $campus];
    }

    private function makeEditableRide(): array
    {
        [$driver, $origin, $firstStop, $secondStop, $campus] = $this->makeRoute();
        $vehicle = $driver->vehicle;
        $ride = Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $origin->id,
            'destination_point_id' => $campus->id,
            'departure_time' => now()->addHours(5),
            'total_seats' => 4,
            'available_seats' => 4,
            'distance_km' => 10,
            'fuel_efficiency_snapshot' => 12,
            'fuel_price_snapshot' => 135,
            'estimated_fuel_cost' => 112.5,
            'toll_cost' => 0,
            'total_non_profit_cost' => 112.5,
            'vehicle_summary' => 'Blue Sedan',
            'fare_method' => 'equal_split',
            'status' => 'open',
        ]);
        foreach ([$origin, $firstStop, $secondStop] as $index => $point) {
            RideStop::create([
                'ride_id' => $ride->id,
                'pickup_point_id' => $point->id,
                'stop_order' => $index + 1,
            ]);
        }

        return [$driver, $ride, $origin, $firstStop, $secondStop];
    }

    private function makeUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $role . '-' . uniqid() . '@g.bracu.ac.bd',
            'student_id' => strtoupper($role) . '-' . uniqid(),
            'phone' => '01700000000',
            'gender' => 'other',
            'role' => $role,
            'driver_status' => $role === 'driver' ? 'approved' : 'not_applicable',
            'email_verified_at' => now(),
            'password' => 'password123',
        ]);
    }
}