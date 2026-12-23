<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\FareCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_request_reserves_a_seat_and_notifies_the_driver(): void
    {
        [$driver, $rider, $ride, $pickupPoint] = $this->makeRide(2);

        $this->actingAs($rider)->post(route('rides.book', $ride), [
            'pickup_point_id' => $pickupPoint->id,
        ])->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'ride_id' => $ride->id,
            'rider_id' => $rider->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'available_seats' => 1]);
    }

    public function test_unexpected_booking_exception_is_not_converted_to_a_friendly_alert_and_rolls_back(): void
    {
        [, $rider, $ride, $pickupPoint] = $this->makeRide(2);
        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('error')
            ->once()
            ->with('Unexpected fare calculation failure.', Mockery::type('array'));
        $this->app->instance(LoggerInterface::class, $logger);

        $this->mock(FareCalculatorService::class, function ($mock): void {
            $mock->shouldReceive('recalculateRideBookingShares')
                ->once()
                ->andThrow(new \RuntimeException('Unexpected fare calculation failure.'));
        });

        $this->actingAs($rider)->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id])
            ->assertStatus(500)
            ->assertSessionMissing('error');

        $this->assertSame(0, Booking::where('ride_id', $ride->id)->count());
        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'available_seats' => 2, 'status' => 'open']);
    }

    public function test_duplicate_active_request_is_rejected_without_using_another_seat(): void
    {
        [, $rider, $ride, $pickupPoint] = $this->makeRide(2);
        $this->actingAs($rider)->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id]);

        $this->from(route('rides.index'))->actingAs($rider)
            ->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id])
            ->assertRedirect(route('rides.index'))
            ->assertSessionHas('error', 'You already have an active booking for this ride. You cannot book it again.');

        $this->assertSame(1, Booking::where('ride_id', $ride->id)->where('rider_id', $rider->id)->count());
        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'available_seats' => 1]);
    }

    public function test_rider_cancellation_releases_the_reserved_seat(): void
    {
        [, $rider, $ride, $pickupPoint] = $this->makeRide(1);
        $this->actingAs($rider)->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id]);
        $booking = Booking::where('ride_id', $ride->id)->firstOrFail();

        $this->actingAs($rider)->patch(route('bookings.status', $booking), ['status' => 'cancelled'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'available_seats' => 1, 'status' => 'open']);
    }

    public function test_rider_can_rebook_after_cancellation_with_a_new_booking_and_notification(): void
    {
        [$driver, $rider, $ride, $pickupPoint] = $this->makeRide(1);

        $this->actingAs($rider)->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id]);
        $firstBooking = Booking::where('ride_id', $ride->id)->firstOrFail();
        $this->actingAs($rider)->patch(route('bookings.status', $firstBooking), ['status' => 'cancelled'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'available_seats' => 1, 'status' => 'open']);
        $this->actingAs($rider)->post(route('rides.book', $ride->fresh()), ['pickup_point_id' => $pickupPoint->id])
            ->assertRedirect(route('bookings.index'));

        $bookings = Booking::where('ride_id', $ride->id)->where('rider_id', $rider->id)->orderBy('id')->get();
        $this->assertCount(2, $bookings);
        $this->assertSame('cancelled', $bookings[0]->status);
        $this->assertSame('pending', $bookings[1]->status);
        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'available_seats' => 0, 'status' => 'full']);
    }

    public function test_booking_request_for_the_last_seat_rejects_later_requests(): void
    {
        [, $firstRider, $ride, $pickupPoint] = $this->makeRide(1);
        $secondRider = $this->makeUser('rider');

        $this->actingAs($firstRider)->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id])
            ->assertRedirect(route('bookings.index'));
        $this->from(route('rides.index'))->actingAs($secondRider)
            ->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id])
            ->assertRedirect(route('rides.index'))
            ->assertSessionHas('error', 'This ride is full. Please choose another ride.');

        $this->assertSame(1, Booking::where('ride_id', $ride->id)->count());
        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'available_seats' => 0, 'status' => 'full']);
    }

    public function test_inactive_ride_restriction_and_invalid_pickup_return_friendly_errors(): void
    {
        [$driver, $rider, $ride, $pickupPoint] = $this->makeRide(2);
        $otherPoint = PickupPoint::create(['name' => 'Not on route', 'area' => 'Other']);

        $this->from(route('rides.index'))->actingAs($rider)
            ->post(route('rides.book', $ride), ['pickup_point_id' => $otherPoint->id])
            ->assertRedirect(route('rides.index'))
            ->assertSessionHas('error', 'Select an approved pickup point on this ride.');

        $driver->update(['gender' => 'male']);
        $rider->update(['gender' => 'female']);
        $ride->update(['same_gender_only' => true]);
        $this->from(route('rides.index'))->actingAs($rider)
            ->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id])
            ->assertRedirect(route('rides.index'))
            ->assertSessionHas('error', 'This ride is restricted to same-gender riders.');

        $ride->update(['same_gender_only' => false, 'status' => 'cancelled']);
        $this->from(route('rides.index'))->actingAs($rider)
            ->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id])
            ->assertRedirect(route('rides.index'))
            ->assertSessionHas('error', 'This ride is no longer available.');

        $this->assertSame(0, Booking::where('ride_id', $ride->id)->count());
        $this->assertSame(2, $ride->fresh()->available_seats);
    }

    public function test_own_ride_is_friendly_but_other_driver_booking_remains_forbidden(): void
    {
        [$driver, , $ride, $pickupPoint] = $this->makeRide(2);
        $otherDriver = $this->makeUser('driver');

        $this->from(route('rides.index'))->actingAs($driver)
            ->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id])
            ->assertRedirect(route('rides.index'))
            ->assertSessionHas('error', 'You cannot book your own ride.');

        $this->actingAs($otherDriver)->post(route('rides.book', $ride), ['pickup_point_id' => $pickupPoint->id])
            ->assertForbidden();

        $this->assertSame(0, Booking::where('ride_id', $ride->id)->count());
        $this->assertSame(2, $ride->fresh()->available_seats);
    }

    private function makeRide(int $seats): array
    {
        $driver = $this->makeUser('driver');
        $rider = $this->makeUser('rider');
        $vehicle = Vehicle::create([
            'user_id' => $driver->id,
            'type' => 'Sedan',
            'plate_number' => 'TEST-' . $driver->id,
            'seat_capacity' => $seats,
            'color' => 'Blue',
            'fuel_type' => 'octane',
            'fuel_efficiency_km_per_unit' => 12,
            'fuel_price_per_unit' => 135,
        ]);
        $pickupPoint = PickupPoint::create(['name' => 'Test pickup', 'area' => 'Test area']);
        $destination = PickupPoint::create(['name' => 'Campus gate', 'area' => 'Campus', 'is_campus_gate' => true]);
        $ride = Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $pickupPoint->id,
            'destination_point_id' => $destination->id,
            'departure_time' => now()->addHours(5),
            'total_seats' => $seats,
            'available_seats' => $seats,
            'distance_km' => 10,
            'fuel_efficiency_snapshot' => 12,
            'fuel_price_snapshot' => 135,
            'estimated_fuel_cost' => 112.5,
            'toll_cost' => 0,
            'total_non_profit_cost' => 112.5,
            'vehicle_summary' => 'Blue Sedan',
            'status' => 'open',
        ]);

        return [$driver, $rider, $ride, $pickupPoint];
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