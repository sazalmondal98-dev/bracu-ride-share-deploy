<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\FareLedger;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\FareLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FareLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_completing_a_ride_creates_one_ledger_entry_per_confirmed_rider(): void
    {
        [$driver, $rider, $ride, $booking] = $this->makeCompletedRideData();

        $this->actingAs($driver)->post(route('rides.confirm', $ride))
            ->assertSessionHas('success');

        $this->actingAs($driver)->post(route('rides.complete', $ride))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'completed']);
        $this->assertDatabaseHas('fare_ledgers', [
            'booking_id' => $booking->id,
            'ride_id' => $ride->id,
            'driver_id' => $driver->id,
            'rider_id' => $rider->id,
            'total_fare' => 120,
            'individual_amount' => 120,
            'owed_by_user_id' => $rider->id,
            'owed_to_user_id' => $driver->id,
            'payment_status' => 'pending',
        ]);

        $ledger = FareLedger::firstOrFail();
        $service = app(FareLedgerService::class);
        $this->assertSame(0, $service->recordCompletedRide($ride->fresh()));
        $this->assertSame(1, FareLedger::where('booking_id', $booking->id)->count());
    }

    public function test_only_ride_participants_can_mark_a_ledger_entry_settled(): void
    {
        [, $rider, , $booking] = $this->makeCompletedRideData();
        $ledger = app(FareLedgerService::class);
        $ride = $booking->ride;
        $booking->update(['status' => 'completed']);
        $ride->update(['status' => 'completed']);
        $ledger->recordCompletedRide($ride->fresh());
        $entry = FareLedger::firstOrFail();
        $otherUser = $this->makeUser('rider');

        $this->actingAs($otherUser)->patch(route('fare-ledger.settle', $entry), ['payment_method' => 'cash'])
            ->assertForbidden();

        $this->actingAs($rider)->patch(route('fare-ledger.settle', $entry), ['payment_method' => 'bkash'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('fare_ledgers', [
            'id' => $entry->id,
            'payment_status' => 'settled',
            'payment_method' => 'bkash',
            'settled_by_user_id' => $rider->id,
        ]);
        $this->assertNotNull($entry->fresh()->settled_at);
    }

    public function test_only_booking_passenger_can_access_and_submit_dedicated_payment_page(): void
    {
        [$driver, $rider, $ride, $booking] = $this->makeCompletedRideData();
        $this->actingAs($driver)->post(route('rides.confirm', $ride));
        $this->actingAs($driver)->post(route('rides.complete', $ride));

        $otherRider = $this->makeUser('rider');

        $this->actingAs($driver)->get(route('bookings.pay', $booking))->assertForbidden();
        $this->actingAs($driver)->post(route('bookings.pay.store', $booking), ['payment_method' => 'cash'])->assertForbidden();

        $this->actingAs($otherRider)->get(route('bookings.pay', $booking))->assertForbidden();
        $this->actingAs($otherRider)->post(route('bookings.pay.store', $booking), ['payment_method' => 'bkash'])->assertForbidden();

        $this->actingAs($rider)->get(route('bookings.pay', $booking))
            ->assertOk()
            ->assertSee('Fare Payment')
            ->assertSee('Confirm &amp; Pay', false);

        $this->actingAs($rider)->post(route('bookings.pay.store', $booking), ['payment_method' => 'nagad'])
            ->assertRedirect(route('bookings.receipt', $booking))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('fare_ledgers', [
            'booking_id' => $booking->id,
            'payment_status' => 'settled',
            'payment_method' => 'nagad',
            'settled_by_user_id' => $rider->id,
        ]);
    }

    public function test_rider_can_pay_confirmed_active_booking_and_view_printable_receipt(): void
    {
        [$driver, $rider, $ride, $booking] = $this->makeCompletedRideData();

        // Active confirmed booking (not yet completed) should show Pay Fare for Rider
        $this->actingAs($rider)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Unpaid / Due')
            ->assertSee('Pay Fare')
            ->assertSee(route('bookings.pay', $booking), false);

        $this->actingAs($rider)->post(route('bookings.pay.store', $booking), [
            'payment_method' => 'bkash',
            'sender_phone' => '01711223344',
            'payment_reference' => 'BKX998877',
        ])
            ->assertRedirect(route('bookings.receipt', $booking))
            ->assertSessionHas('success');

        $ledger = FareLedger::where('booking_id', $booking->id)->firstOrFail();

        $this->actingAs($rider)->get(route('bookings.receipt', $booking))
            ->assertOk()
            ->assertSee('Payment Receipt')
            ->assertSee($ledger->receiptNumber())
            ->assertSee('PAID')
            ->assertSee('bKash')
            ->assertSee('BKX998877')
            ->assertSee('Print Receipt');

        // Bookings and Fare Ledger now show View Receipt
        $this->actingAs($rider)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('View Receipt')
            ->assertSee(route('bookings.receipt', $booking), false);

        $this->actingAs($rider)->get(route('fare-ledger.index'))
            ->assertOk()
            ->assertSee('View Receipt')
            ->assertSee(route('bookings.receipt', $booking), false);
    }

    public function test_driver_sees_receive_only_status_and_cash_on_hand_mark_received_button(): void
    {
        [$driver, $rider, $ride, $booking] = $this->makeCompletedRideData();
        $driver->paymentMethod()->create(['method' => 'cash_on_hand', 'wallet_identifier' => null]);

        $this->actingAs($driver)->post(route('rides.confirm', $ride));
        $this->actingAs($driver)->post(route('rides.complete', $ride));

        $this->actingAs($driver)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Pending Payment')
            ->assertSee('Mark as Received')
            ->assertDontSee('Pay Fare')
            ->assertDontSee('name="payment_method" id', false);

        $this->actingAs($driver)->get(route('fare-ledger.index'))
            ->assertOk()
            ->assertSee('Mark as Received')
            ->assertDontSee('<select name="payment_method"', false)
            ->assertDontSee('Pay Fare');

        $this->actingAs($rider)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Pay Fare')
            ->assertSee(route('bookings.pay', $booking), false);
    }

    private function makeCompletedRideData(): array
    {
        $driver = $this->makeUser('driver');
        $rider = $this->makeUser('rider');
        $vehicle = Vehicle::create([
            'user_id' => $driver->id,
            'type' => 'Sedan',
            'plate_number' => 'LEDGER-' . $driver->id,
            'seat_capacity' => 4,
            'color' => 'Blue',
            'fuel_type' => 'octane',
            'fuel_efficiency_km_per_unit' => 12,
            'fuel_price_per_unit' => 135,
        ]);
        $origin = PickupPoint::create(['name' => 'Ledger origin', 'area' => 'North']);
        $campus = PickupPoint::create(['name' => 'Ledger gate', 'area' => 'Campus', 'is_campus_gate' => true]);
        $ride = Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $origin->id,
            'destination_point_id' => $campus->id,
            'departure_time' => now()->subHour(),
            'total_seats' => 4,
            'available_seats' => 3,
            'distance_km' => 10,
            'fuel_efficiency_snapshot' => 12,
            'fuel_price_snapshot' => 135,
            'estimated_fuel_cost' => 120,
            'toll_cost' => 0,
            'total_non_profit_cost' => 120,
            'vehicle_summary' => 'Blue Sedan',
            'fare_method' => 'equal_split',
            'status' => 'open',
        ]);
        $booking = Booking::create([
            'ride_id' => $ride->id,
            'rider_id' => $rider->id,
            'pickup_point_id' => $origin->id,
            'seats_booked' => 1,
            'distance_km' => 10,
            'calculated_fare_share' => 120,
            'status' => 'confirmed',
        ]);

        return [$driver, $rider, $ride, $booking];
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