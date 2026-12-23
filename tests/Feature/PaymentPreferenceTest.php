<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\User;
use App\Models\UserPaymentMethod;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentPreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_identifier_is_encrypted_and_visible_only_to_confirmed_ride_participants(): void
    {
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        [$driver, $rider, $other, $ride, $origin] = $this->makeRide();
        Booking::create([
            'ride_id' => $ride->id,
            'rider_id' => $rider->id,
            'pickup_point_id' => $origin->id,
            'seats_booked' => 1,
            'distance_km' => 10,
            'calculated_fare_share' => 10,
            'status' => 'confirmed',
        ]);

        $this->actingAs($rider)->put(route('profile.payment-method.update'), [
            'method' => 'bkash',
            'wallet_identifier' => '01712345678',
        ])->assertSessionHas('success');

        $this->assertSame('bkash', $rider->fresh()->paymentMethod->method);
        $this->assertSame('01712345678', $rider->fresh()->paymentMethod->wallet_identifier);
        $this->assertNotSame('01712345678', DB::table('user_payment_methods')->where('user_id', $rider->id)->value('wallet_identifier'));
        $this->assertTrue($driver->fresh()->canViewPaymentDetailsOf($rider->fresh()));
        $this->assertFalse($other->canViewPaymentDetailsOf($rider->fresh()));
    }

    public function test_cash_preference_unlinks_wallet_identifier(): void
    {
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
        $user = $this->makeUser('rider');
        UserPaymentMethod::create(['user_id' => $user->id, 'method' => 'nagad', 'wallet_identifier' => '01712345678']);

        $this->actingAs($user)->put(route('profile.payment-method.update'), ['method' => 'cash_on_hand'])
            ->assertSessionHas('success');

        $this->assertSame('cash_on_hand', $user->fresh()->paymentMethod->method);
        $this->assertNull($user->fresh()->paymentMethod->wallet_identifier);
    }

    private function makeRide(): array
    {
        $driver = $this->makeUser('driver');
        $rider = $this->makeUser('rider');
        $other = $this->makeUser('rider');
        $vehicle = Vehicle::create([
            'user_id' => $driver->id,
            'type' => 'Sedan',
            'plate_number' => 'PAYMENT-' . $driver->id,
            'seat_capacity' => 4,
            'color' => 'Blue',
            'fuel_type' => 'octane',
            'fuel_efficiency_km_per_unit' => 12,
            'fuel_price_per_unit' => 135,
        ]);
        $origin = PickupPoint::create(['name' => 'Payment origin', 'area' => 'North']);
        $campus = PickupPoint::create(['name' => 'Payment gate', 'area' => 'Campus', 'is_campus_gate' => true]);
        $ride = Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $origin->id,
            'destination_point_id' => $campus->id,
            'departure_time' => now()->addDay(),
            'total_seats' => 4,
            'available_seats' => 4,
            'distance_km' => 10,
            'fuel_efficiency_snapshot' => 12,
            'fuel_price_snapshot' => 135,
            'estimated_fuel_cost' => 112.5,
            'toll_cost' => 0,
            'total_non_profit_cost' => 112.5,
            'vehicle_summary' => 'Blue Sedan',
            'status' => 'open',
        ]);

        return [$driver, $rider, $other, $ride, $origin];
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