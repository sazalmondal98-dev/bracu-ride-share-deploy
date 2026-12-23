<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Booking;
use App\Models\FareLedger;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\RideStop;
use App\Models\RouteDistance;
use App\Models\TrustScoreLog;
use App\Models\User;
use App\Models\UserPaymentMethod;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederAndTrustUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_consistent_demo_data_and_is_idempotent(): void
    {
        $this->seed();

        $firstCounts = $this->snapshotCounts();

        $this->assertSame(8, $firstCounts['areas']);
        $this->assertSame(9, $firstCounts['pickup_points']);
        $this->assertSame(0, PickupPoint::whereNull('area_id')->count());
        $this->assertSame(11, $firstCounts['route_distances']);
        $this->assertSame(4, $firstCounts['users']);
        $this->assertGreaterThanOrEqual(3, Ride::where('departure_time', '>', now())->where('status', 'open')->count());
        $this->assertGreaterThanOrEqual(1, Booking::where('status', 'pending')->count());
        $this->assertGreaterThanOrEqual(1, Booking::where('status', 'completed')->count());
        $this->assertSame(Booking::where('status', 'completed')->count(), $firstCounts['fare_ledgers']);

        $completedBooking = Booking::where('status', 'completed')->firstOrFail();
        $ledger = FareLedger::where('booking_id', $completedBooking->id)->firstOrFail();
        $this->assertSame((float) $completedBooking->ride->total_non_profit_cost, (float) $ledger->total_fare);
        $this->assertSame((float) $completedBooking->calculated_fare_share, (float) $ledger->individual_amount);

        // Verify seat availability matches active bookings on every future ride
        Ride::where('departure_time', '>', now())->get()->each(function (Ride $ride): void {
            $activeSeats = (int) $ride->bookings()->whereIn('status', ['pending', 'confirmed'])->sum('seats_booked');
            $this->assertSame($ride->total_seats - $activeSeats, $ride->available_seats);
        });

        // Verify future rides and pending booking appear in UI for rider and driver
        $rider = User::where('email', 'lamisa.rider@g.bracu.ac.bd')->firstOrFail();
        $driver = User::where('email', 'sazal.driver@g.bracu.ac.bd')->firstOrFail();

        $this->actingAs($rider)->get(route('rides.index'))
            ->assertOk()
            ->assertSee('Uttara Sector 7')
            ->assertSee('Gulshan 2 Circle');

        $this->actingAs($driver)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Accept')
            ->assertSee('Decline');

        $this->actingAs($driver)->get(route('fare-ledger.index'))
            ->assertOk()
            ->assertSee('Dhanmondi 27');

        // Re-running DatabaseSeeder must not duplicate any records
        $this->seed();

        $this->assertSame($firstCounts, $this->snapshotCounts());
    }

    public function test_trust_score_page_displays_correct_role_labels_for_admin_driver_and_rider(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@bracu.ac.bd')->firstOrFail();
        $driver = User::where('email', 'sazal.driver@g.bracu.ac.bd')->firstOrFail();
        $rider = User::where('email', 'lamisa.rider@g.bracu.ac.bd')->firstOrFail();

        $this->actingAs($admin)->get(route('trust.index'))
            ->assertOk()
            ->assertSee('Administrator Account')
            ->assertDontSee('Rider Account');

        $this->actingAs($driver)->get(route('trust.index'))
            ->assertOk()
            ->assertSee('Not Yet Earned')
            ->assertDontSee('Administrator Account')
            ->assertDontSee('Rider Account');

        $this->actingAs($rider)->get(route('trust.index'))
            ->assertOk()
            ->assertSee('Rider Account')
            ->assertDontSee('Administrator Account');
    }

    private function snapshotCounts(): array
    {
        return [
            'areas' => Area::count(),
            'pickup_points' => PickupPoint::count(),
            'route_distances' => RouteDistance::count(),
            'users' => User::count(),
            'vehicles' => Vehicle::count(),
            'payment_methods' => UserPaymentMethod::count(),
            'rides' => Ride::count(),
            'ride_stops' => RideStop::count(),
            'bookings' => Booking::count(),
            'fare_ledgers' => FareLedger::count(),
            'trust_logs' => TrustScoreLog::count(),
        ];
    }
}
