<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\SystemNotification;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class DepartureReminderSchedulingTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_dispatch_sends_idempotent_reminders_to_driver_and_confirmed_rider(): void
    {
        $driver = $this->makeUser('driver');
        $rider = $this->makeUser('rider');
        $admin = $this->makeUser('admin');
        $vehicle = $this->makeVehicle($driver);
        $origin = PickupPoint::create(['name' => 'North Origin', 'area' => 'North']);
        $destination = PickupPoint::create(['name' => 'Campus Gate', 'area' => 'Campus']);
        $ride = Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $origin->id,
            'destination_point_id' => $destination->id,
            'departure_time' => now()->addHours(3),
            'total_seats' => 4,
            'available_seats' => 3,
            'distance_km' => 10,
            'fuel_efficiency_snapshot' => 12,
            'fuel_price_snapshot' => 135,
            'estimated_fuel_cost' => 100,
            'toll_cost' => 0,
            'total_non_profit_cost' => 100,
            'vehicle_summary' => 'White Sedan',
            'status' => 'open',
        ]);
        Booking::create([
            'ride_id' => $ride->id,
            'rider_id' => $rider->id,
            'pickup_point_id' => $origin->id,
            'seats_booked' => 1,
            'distance_km' => 10,
            'calculated_fare_share' => 100,
            'status' => 'confirmed',
        ]);

        $service = app(NotificationService::class);
        $this->assertSame(2, $service->dispatchDepartureRemindersForAllUsers());
        $this->assertSame(0, $service->dispatchDepartureRemindersForAllUsers());
        $this->assertSame(1, SystemNotification::where('user_id', $driver->id)->where('category', 'departure_reminder')->count());
        $this->assertSame(1, SystemNotification::where('user_id', $rider->id)->where('category', 'departure_reminder')->count());
        $this->assertSame(0, SystemNotification::where('user_id', $admin->id)->count());
    }

    public function test_departure_reminder_job_is_registered_for_five_minute_scheduling(): void
    {
        Artisan::call('schedule:list');

        $this->assertStringContainsString('departure-reminders', Artisan::output());
    }

    private function makeUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $role . '-' . uniqid() . '@example.test',
            'student_id' => strtoupper($role) . '-' . uniqid(),
            'phone' => '01700000000',
            'gender' => 'other',
            'role' => $role,
            'driver_status' => $role === 'driver' ? 'approved' : 'not_applicable',
            'email_verified_at' => now(),
            'password' => 'password123',
        ]);
    }

    private function makeVehicle(User $driver): Vehicle
    {
        return Vehicle::create([
            'user_id' => $driver->id,
            'type' => 'Sedan',
            'plate_number' => 'REMIND-' . uniqid(),
            'seat_capacity' => 4,
            'color' => 'White',
        ]);
    }
}
