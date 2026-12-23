<?php

namespace Tests\Feature;

use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RideConfirmationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_must_confirm_before_ending_and_cannot_cancel_after_confirming(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver',
            'driver_status' => 'approved',
            'student_id' => '22101999',
            'phone' => '01700000099',
            'gender' => 'male',
        ]);

        $vehicle = Vehicle::create([
            'user_id' => $driver->id,
            'type' => 'car',
            'make_model' => 'Toyota Axio',
            'color' => 'White',
            'plate_number' => 'DHA-11-2233',
            'seat_capacity' => 3,
            'fuel_type' => 'octane',
            'fuel_efficiency_km_per_unit' => 12,
            'fuel_price_per_unit' => 130,
        ]);

        $origin = PickupPoint::create([
            'name' => 'Banani',
            'area' => 'Banani',
            'is_campus_gate' => false,
        ]);
        $campus = PickupPoint::create([
            'name' => 'BRACU Gate 1',
            'area' => 'Merul Badda',
            'is_campus_gate' => true,
        ]);

        $ride = Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $origin->id,
            'destination_point_id' => $campus->id,
            'departure_time' => now()->addHours(2),
            'total_seats' => 3,
            'available_seats' => 3,
            'same_gender_only' => false,
            'fare_method' => 'equal_split',
            'distance_km' => 6,
            'fuel_efficiency_snapshot' => 12,
            'fuel_price_snapshot' => 130,
            'estimated_fuel_cost' => 65,
            'toll_cost' => 0,
            'total_non_profit_cost' => 65,
            'vehicle_summary' => 'Toyota Axio (White) - Plate: DHA-11-2233',
            'status' => 'open',
        ]);

        // Before confirmation: dashboard shows Confirm Ride & Cancel ride, not End Ride
        $this->actingAs($driver)->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Confirm Ride')
            ->assertSee('Cancel ride')
            ->assertDontSee('>End Ride<', false);

        // Before confirmation: cannot end ride
        $this->actingAs($driver)->post(route('rides.complete', $ride))
            ->assertSessionHas('error', 'Please confirm the ride before ending it.');
        $this->assertSame('open', $ride->fresh()->status);

        // Confirm the ride
        $this->actingAs($driver)->post(route('rides.confirm', $ride))
            ->assertSessionHas('success');
        $this->assertNotNull($ride->fresh()->confirmed_at);

        // After confirmation: dashboard shows End Ride and Confirmed badge, not Cancel ride or Confirm Ride
        $this->actingAs($driver)->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Confirmed')
            ->assertSee('End Ride')
            ->assertDontSee('Cancel ride')
            ->assertDontSee('Confirm Ride');

        // After confirmation: cannot cancel
        $this->actingAs($driver)->post(route('rides.cancel', $ride), [
            'cancellation_reason' => 'Changed mind',
        ])->assertSessionHas('error', 'Confirmed rides cannot be cancelled.');
        $this->assertSame('open', $ride->fresh()->status);

        // After confirmation: can end the ride
        $this->actingAs($driver)->post(route('rides.complete', $ride))
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('success');
        $this->assertSame('completed', $ride->fresh()->status);
    }
}
