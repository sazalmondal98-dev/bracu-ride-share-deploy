<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\FareLedger;
use App\Models\LoyaltyTransaction;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\TrustScoreLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\TrustScoreService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TrustScoreAndLoyaltyTest extends TestCase
{
    use RefreshDatabase;

    public function test_completing_rides_updates_trust_score_and_grants_verified_badge_to_eligible_driver(): void
    {
        [$driver, $rider, $origin, $campus, $vehicle] = $this->makeParticipants();
        $this->assertFalse($driver->isTrustedVerified());

        foreach ([1, 2] as $daysAgo) {
            $ride = $this->makeRide($driver, $vehicle, $origin, $campus, now()->subHours($daysAgo));
            Booking::create([
                'ride_id' => $ride->id,
                'rider_id' => $rider->id,
                'pickup_point_id' => $origin->id,
                'seats_booked' => 1,
                'distance_km' => 10,
                'calculated_fare_share' => 100,
                'status' => 'confirmed',
            ]);

            $this->actingAs($driver)->post(route('rides.confirm', $ride))->assertSessionHas('success');
            $this->actingAs($driver)->post(route('rides.complete', $ride))->assertSessionHas('success');
        }

        $driver->refresh();
        $rider->refresh();

        $this->assertSame(2, $driver->completed_trips_count);
        $this->assertGreaterThanOrEqual(80.0, $driver->trust_score);
        $this->assertTrue($driver->isTrustedVerified());
        $this->assertSame('verified', $driver->trust_tier);
        $this->assertSame(2, $rider->completed_trips_count);
        $this->assertFalse($rider->isTrustedVerified());
        $this->assertGreaterThanOrEqual(1, TrustScoreLog::where('user_id', $driver->id)->count());
    }

    public function test_verified_high_scoring_drivers_appear_first_in_ride_search_results(): void
    {
        [$lowDriver, $rider, $origin, $campus, $lowVehicle] = $this->makeParticipants();
        $highDriver = $this->makeUser('driver', ['name' => 'Trusted Captain']);
        $highVehicle = $this->makeVehicle($highDriver, 'HIGH-1');

        $lowDriver->update(['trust_score' => 65.0, 'is_verified_trusted' => false, 'trust_tier' => 'good']);
        $highDriver->update(['trust_score' => 92.0, 'is_verified_trusted' => true, 'trust_tier' => 'verified']);

        $soonerRide = $this->makeRide($lowDriver, $lowVehicle, $origin, $campus, now()->addHours(2));
        $laterTrustedRide = $this->makeRide($highDriver, $highVehicle, $origin, $campus, now()->addHours(6));

        $response = $this->actingAs($rider)->get(route('rides.index'));
        $response->assertOk();
        $response->assertSee('Verified');

        $rides = $response->viewData('rides');
        $this->assertSame([$laterTrustedRide->id, $soonerRide->id], $rides->pluck('id')->all());
    }

    public function test_low_scoring_users_receive_warnings_and_restrictions_and_are_blocked_from_booking_and_posting(): void
    {
        [$driver, $rider, $origin, $campus, $vehicle] = $this->makeParticipants();
        $service = app(TrustScoreService::class);

        // 2 complaints drop score from 77 to 53 => warning tier (< 60)
        $warnedRider = $service->syncExternalComplaints($rider, 2, 'test_warning');
        $this->assertSame('warned', $warnedRider->trust_tier);
        $this->assertNotNull($warnedRider->trust_warning_message);
        $this->actingAs($warnedRider)->get(route('trust.index'))
            ->assertOk()
            ->assertSee('Low trust score warning');

        // 4 complaints drop score from 77 to 29 => restricted tier (< 40)
        $restrictedRider = $service->syncExternalComplaints($warnedRider, 4, 'test_restriction');
        $this->assertTrue($restrictedRider->isTrustRestricted());
        $this->assertSame('restricted', $restrictedRider->trust_tier);

        $openRide = $this->makeRide($driver, $vehicle, $origin, $campus, now()->addHours(5));
        $this->from(route('rides.index'))
            ->actingAs($restrictedRider)
            ->post(route('rides.book', $openRide), ['pickup_point_id' => $origin->id])
            ->assertRedirect(route('rides.index'))
            ->assertSessionHas('error');
        $this->assertSame(0, Booking::where('rider_id', $restrictedRider->id)->count());

        $restrictedDriver = $service->syncExternalComplaints($driver, 4, 'driver_restriction');
        $this->assertTrue($restrictedDriver->isTrustRestricted());
        $this->actingAs($restrictedDriver)->get(route('rides.create'))->assertRedirect(route('trust.index'));
    }

    public function test_trust_score_is_ready_for_future_m3_2_ratings_and_m3_5_complaints_tables(): void
    {
        [$driver, $rider, $origin, $campus, $vehicle] = $this->makeParticipants();
        $service = app(TrustScoreService::class);

        $rated = $service->syncExternalRating($driver, 5.0, 4, 'm3_2_hook');
        $this->assertSame(5.0, $rated->average_rating);
        $this->assertSame(4, $rated->ratings_count);
        $this->assertGreaterThan(80.0, $rated->trust_score);

        // Populate M3-2 `ratings` and M3-5 `complaints` tables (or create fallback schema if isolated)
        $ride1 = $this->makeRide($driver, $vehicle, $origin, $campus, now()->subHours(2));
        $ride2 = $this->makeRide($driver, $vehicle, $origin, $campus, now()->subHour());
        $booking1 = Booking::create([
            'ride_id' => $ride1->id,
            'rider_id' => $rider->id,
            'pickup_point_id' => $origin->id,
            'seats_booked' => 1,
            'distance_km' => 10,
            'calculated_fare_share' => 100,
            'status' => 'confirmed',
        ]);
        $booking2 = Booking::create([
            'ride_id' => $ride2->id,
            'rider_id' => $rider->id,
            'pickup_point_id' => $origin->id,
            'seats_booked' => 1,
            'distance_km' => 10,
            'calculated_fare_share' => 100,
            'status' => 'confirmed',
        ]);

        if (!Schema::hasTable('ratings')) {
            Schema::create('ratings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ratee_id');
                $table->unsignedTinyInteger('rating');
            });
            DB::table('ratings')->insert([
                ['ratee_id' => $driver->id, 'rating' => 2],
                ['ratee_id' => $driver->id, 'rating' => 2],
            ]);
        } else {
            DB::table('ratings')->insert([
                [
                    'booking_id' => $booking1->id,
                    'ride_id' => $ride1->id,
                    'rater_id' => $rider->id,
                    'ratee_id' => $driver->id,
                    'rater_role' => 'rider',
                    'stars' => 2,
                    'moderation_status' => 'approved',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'booking_id' => $booking2->id,
                    'ride_id' => $ride2->id,
                    'rater_id' => $rider->id,
                    'ratee_id' => $driver->id,
                    'rater_role' => 'rider',
                    'stars' => 2,
                    'moderation_status' => 'approved',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (!Schema::hasTable('complaints')) {
            Schema::create('complaints', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reported_user_id');
            });
            DB::table('complaints')->insert([
                ['reported_user_id' => $driver->id],
                ['reported_user_id' => $driver->id],
            ]);
        } else {
            DB::table('complaints')->insert([
                [
                    'reporter_id' => $rider->id,
                    'reported_user_id' => $driver->id,
                    'booking_id' => $booking1->id,
                    'reason' => 'Late Pickup',
                    'description' => 'Sample complaint 1',
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'reporter_id' => $rider->id,
                    'reported_user_id' => $driver->id,
                    'booking_id' => $booking2->id,
                    'reason' => 'Misconduct',
                    'description' => 'Sample complaint 2',
                    'status' => 'resolved',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        $recalculated = $service->recalculateForUser($driver->fresh(), 'peer_tables_sync');
        $this->assertSame(2.0, $recalculated->average_rating);
        $this->assertSame(2, $recalculated->ratings_count);
        $this->assertSame(2, $recalculated->complaints_count);
        $this->assertLessThan(60.0, $recalculated->trust_score);
    }

    public function test_loyal_client_can_receive_discount_or_earn_and_redeem_cashback(): void
    {
        [$driver, $rider, $origin, $campus, $vehicle] = $this->makeParticipants();
        $service = app(TrustScoreService::class);

        // Give rider 3 completed trips so they become loyal-eligible (>= 3 trips & trust >= 75)
        foreach ([1, 2, 3] as $idx) {
            $pastRide = $this->makeRide($driver, $vehicle, $origin, $campus, now()->subDays($idx));
            Booking::create([
                'ride_id' => $pastRide->id,
                'rider_id' => $rider->id,
                'pickup_point_id' => $origin->id,
                'seats_booked' => 1,
                'distance_km' => 10,
                'calculated_fare_share' => 100,
                'status' => 'completed',
            ]);
        }
        $rider = $service->recalculateForUser($rider, 'loyalty_check');
        $this->assertTrue($rider->isLoyalClient());

        // 1. Choose instant discount preference and book a ride
        $this->actingAs($rider)->put(route('trust.loyalty-preference'), [
            'loyalty_preference' => 'discount',
        ])->assertSessionHas('success');

        $discountRide = $this->makeRide($driver, $vehicle, $origin, $campus, now()->addHours(4));
        $this->actingAs($rider)->post(route('rides.book', $discountRide), [
            'pickup_point_id' => $origin->id,
            'loyalty_benefit' => 'discount',
        ])->assertRedirect(route('bookings.index'));

        $discountBooking = Booking::where('ride_id', $discountRide->id)->firstOrFail();
        $this->assertSame('discount', $discountBooking->loyalty_benefit_type);
        $this->assertSame(10.0, $discountBooking->loyalty_discount_amount);
        $this->assertSame(90.0, $discountBooking->netFareShare());

        // Accept and complete discounted ride -> FareLedger reflects net payable 90.00
        $this->actingAs($driver)->patch(route('bookings.status', $discountBooking), ['status' => 'confirmed']);
        $discountRide->update(['departure_time' => now()->subMinute()]);
        $this->actingAs($driver)->post(route('rides.confirm', $discountRide))->assertSessionHas('success');
        $this->actingAs($driver)->post(route('rides.complete', $discountRide))->assertSessionHas('success');
        $this->assertDatabaseHas('fare_ledgers', [
            'booking_id' => $discountBooking->id,
            'individual_amount' => 90.0,
        ]);

        // 2. Earn 10% cashback on completed ride
        $cashbackRide = $this->makeRide($driver, $vehicle, $origin, $campus, now()->addHours(6));
        $this->actingAs($rider)->post(route('rides.book', $cashbackRide), [
            'pickup_point_id' => $origin->id,
            'loyalty_benefit' => 'cashback',
        ])->assertRedirect(route('bookings.index'));
        $cashbackBooking = Booking::where('ride_id', $cashbackRide->id)->firstOrFail();
        $this->actingAs($driver)->patch(route('bookings.status', $cashbackBooking), ['status' => 'confirmed']);
        $cashbackRide->update(['departure_time' => now()->subMinute()]);
        $this->actingAs($driver)->post(route('rides.confirm', $cashbackRide))->assertSessionHas('success');
        $this->actingAs($driver)->post(route('rides.complete', $cashbackRide))->assertSessionHas('success');

        $this->assertSame(10.0, (float) $rider->fresh()->loyalty_cashback_balance);
        $this->assertSame(10.0, (float) $cashbackBooking->fresh()->cashback_awarded);

        // 3. Redeem cashback on a booking, then cancel before cutoff -> cashback refunded
        $redeemRide = $this->makeRide($driver, $vehicle, $origin, $campus, now()->addHours(10));
        $this->actingAs($rider)->post(route('rides.book', $redeemRide), [
            'pickup_point_id' => $origin->id,
            'loyalty_benefit' => 'cashback_redeem',
        ])->assertRedirect(route('bookings.index'));
        $redeemBooking = Booking::where('ride_id', $redeemRide->id)->firstOrFail();
        $this->assertSame('cashback_redeem', $redeemBooking->loyalty_benefit_type);
        $this->assertSame(10.0, $redeemBooking->loyalty_discount_amount);
        $this->assertSame(0.0, (float) $rider->fresh()->loyalty_cashback_balance);

        $this->actingAs($rider)->patch(route('bookings.status', $redeemBooking), ['status' => 'cancelled'])
            ->assertSessionHas('success');
        $this->assertSame(10.0, (float) $rider->fresh()->loyalty_cashback_balance);
        $this->assertDatabaseHas('loyalty_transactions', [
            'booking_id' => $redeemBooking->id,
            'type' => 'cashback_refunded',
            'amount' => 10.0,
        ]);
    }

    public function test_trust_endpoints_enforce_authentication_authorization_and_validation(): void
    {
        $this->get(route('trust.index'))->assertRedirect(route('login'));

        [$driver, $rider] = $this->makeParticipants();

        $this->actingAs($rider)->post(route('admin.trust.recalculate', $driver))->assertForbidden();

        $this->actingAs($rider)->put(route('trust.loyalty-preference'), [
            'loyalty_preference' => 'free_money',
        ])->assertSessionHasErrors('loyalty_preference');
    }

    private function makeParticipants(): array
    {
        $driver = $this->makeUser('driver');
        $rider = $this->makeUser('rider');
        $vehicle = $this->makeVehicle($driver, 'TRUST-' . $driver->id);
        $origin = PickupPoint::create(['name' => 'Trust Origin', 'area' => 'Uttara']);
        $campus = PickupPoint::create(['name' => 'BRACU Gate', 'area' => 'Merul Badda', 'is_campus_gate' => true]);

        return [$driver, $rider, $origin, $campus, $vehicle];
    }

    private function makeUser(string $role, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($role),
            'email' => $role . '-' . uniqid() . '@g.bracu.ac.bd',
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
            'fuel_type' => 'octane',
            'fuel_efficiency_km_per_unit' => 12,
            'fuel_price_per_unit' => 135,
        ]);
    }

    private function makeRide(User $driver, Vehicle $vehicle, PickupPoint $origin, PickupPoint $campus, $departure): Ride
    {
        return Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $origin->id,
            'destination_point_id' => $campus->id,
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
            'fare_method' => 'equal_split',
            'status' => 'open',
        ]);
    }
}
