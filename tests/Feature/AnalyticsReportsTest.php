<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnalyticsReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_most_reported_users_report_respects_date_and_booking_area_filters(): void
    {
        $reporter = $this->makeUser('rider');
        $reportedUser = $this->makeUser('driver');
        $vehicle = $this->makeVehicle($reportedUser);
        $area = Area::create(['name' => 'North']);
        $origin = PickupPoint::create(['name' => 'North Origin', 'area' => 'North', 'area_id' => $area->id]);
        $destination = PickupPoint::create(['name' => 'Campus Gate', 'area' => 'Campus']);
        $ride = $this->makeRide($reportedUser, $vehicle, $origin, $destination);
        $booking = Booking::create([
            'ride_id' => $ride->id,
            'rider_id' => $reporter->id,
            'pickup_point_id' => $origin->id,
            'seats_booked' => 1,
            'distance_km' => 10,
            'calculated_fare_share' => 100,
            'status' => 'completed',
        ]);

        $linkedComplaint = Complaint::create([
            'reporter_id' => $reporter->id,
            'reported_user_id' => $reportedUser->id,
            'booking_id' => $booking->id,
            'reason' => 'Unsafe Driving',
            'description' => 'Linked report',
            'status' => 'pending',
        ]);
        DB::table('complaints')->where('id', $linkedComplaint->id)->update([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);
        Complaint::create([
            'reporter_id' => $reporter->id,
            'reported_user_id' => $reportedUser->id,
            'reason' => 'Other Safety Concern',
            'description' => 'Unlinked report',
            'status' => 'pending',
        ]);

        $service = app(AnalyticsService::class);
        $allReports = $service->getExportRows('most_reported_users', null, null, null);
        $northReports = $service->getExportRows('most_reported_users', null, null, 'North');
        $recentReports = $service->getExportRows('most_reported_users', now()->toDateString(), null, null);

        $this->assertSame(2, (int) $allReports['rows'][0][3]);
        $this->assertSame(1, (int) $northReports['rows'][0][3]);
        $this->assertSame(1, (int) $recentReports['rows'][0][3]);
    }

    public function test_admin_analytics_page_displays_report_table_and_export_endpoint_returns_csv(): void
    {
        $admin = $this->makeUser('admin');
        $reporter = $this->makeUser('rider');
        $reportedUser = $this->makeUser('driver');
        Complaint::create([
            'reporter_id' => $reporter->id,
            'reported_user_id' => $reportedUser->id,
            'reason' => 'Unsafe Driving',
            'description' => 'Sample report',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.analytics.index'));

        $response->assertOk()
            ->assertSee('Most Reported Users')
            ->assertSee($reportedUser->name)
            ->assertSee('most_reported_users');

        $this->actingAs($admin)
            ->get(route('admin.analytics.export', ['type' => 'most_reported_users']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=utf-8');
    }

    private function makeUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' ' . uniqid(),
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
            'plate_number' => 'REPORT-' . uniqid(),
            'seat_capacity' => 4,
            'color' => 'White',
        ]);
    }

    private function makeRide(User $driver, Vehicle $vehicle, PickupPoint $origin, PickupPoint $destination): Ride
    {
        return Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $origin->id,
            'destination_point_id' => $destination->id,
            'departure_time' => now()->addDays(2),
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
