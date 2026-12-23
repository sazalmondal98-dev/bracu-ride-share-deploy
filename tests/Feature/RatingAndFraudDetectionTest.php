<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PickupPoint;
use App\Models\Rating;
use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingAndFraudDetectionTest extends TestCase
{
    use RefreshDatabase;

    private function createRideAndBooking(
        string $bookingStatus = 'completed',
        ?User $driver = null,
        ?User $rider = null,
        int $createdMinutesAgo = 60
    ): array {
        $driver ??= User::factory()->create([
            'role' => 'driver',
            'driver_status' => 'approved',
            'student_id' => 'D' . rand(100000, 999999),
            'phone' => '0170000' . rand(1000, 9999),
            'gender' => 'male',
            'home_area' => 'Banani',
            'email_verified_at' => now(),
        ]);

        $vehicle = $driver->vehicle ?? Vehicle::create([
            'user_id' => $driver->id,
            'type' => 'Sedan',
            'model_name' => 'Toyota Axio',
            'plate_number' => 'DHA-' . rand(1000, 9999),
            'seat_capacity' => 3,
            'color' => 'White',
            'fuel_type' => 'octane',
            'fuel_efficiency_km_per_unit' => 12,
            'fuel_price_per_unit' => 135,
        ]);

        $rider ??= User::factory()->create([
            'role' => 'rider',
            'student_id' => 'R' . rand(100000, 999999),
            'phone' => '0180000' . rand(1000, 9999),
            'gender' => 'male',
            'home_area' => 'Uttara',
            'email_verified_at' => now(),
        ]);

        $origin = PickupPoint::firstOrCreate(
            ['name' => 'Uttara Sector 7'],
            ['area' => 'Uttara', 'landmark' => 'Rajlakshmi', 'is_campus_gate' => false]
        );
        $destination = PickupPoint::firstOrCreate(
            ['name' => 'BRACU Gate 1'],
            ['area' => 'Merul Badda', 'landmark' => 'Main Gate', 'is_campus_gate' => true]
        );

        $ride = Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $origin->id,
            'destination_point_id' => $destination->id,
            'departure_time' => now()->subHours(2),
            'total_seats' => 3,
            'available_seats' => 2,
            'same_gender_only' => false,
            'distance_km' => 12.0,
            'fuel_efficiency_snapshot' => 12.0,
            'fuel_price_snapshot' => 135.0,
            'estimated_fuel_cost' => 135.0,
            'toll_cost' => 0.0,
            'total_non_profit_cost' => 135.0,
            'vehicle_summary' => $vehicle->summary,
            'status' => $bookingStatus === 'completed' ? 'completed' : 'open',
        ]);

        $booking = Booking::create([
            'ride_id' => $ride->id,
            'rider_id' => $rider->id,
            'pickup_point_id' => $origin->id,
            'seats_booked' => 1,
            'distance_km' => 12.0,
            'calculated_fare_share' => 135.0,
            'status' => $bookingStatus,
        ]);

        // Backdate created_at so normal tests don't trigger rapid-completion anomaly
        Booking::where('id', $booking->id)->update([
            'created_at' => now()->subMinutes($createdMinutesAgo),
        ]);
        $booking->refresh();

        return compact('driver', 'rider', 'ride', 'booking');
    }

    public function test_rider_and_driver_can_rate_each_other_on_completed_booking(): void
    {
        ['driver' => $driver, 'rider' => $rider, 'booking' => $booking] = $this->createRideAndBooking('completed');

        $this->actingAs($rider)
            ->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->post(route('bookings.ratings.store', $booking), [
                'stars' => 5,
                'comment' => 'Smooth and punctual ride to campus!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($driver)
            ->withServerVariables(['REMOTE_ADDR' => '10.0.1.2'])
            ->post(route('bookings.ratings.store', $booking), [
                'stars' => 4,
                'comment' => 'Polite rider, arrived on time.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('ratings', 2);
        $this->assertEquals(5.0, $driver->averageRating());
        $this->assertEquals(4.0, $rider->averageRating());
    }

    public function test_cannot_rate_uncompleted_booking_or_duplicate_or_unauthorized(): void
    {
        ['booking' => $pendingBooking, 'rider' => $rider] = $this->createRideAndBooking('confirmed');

        $this->actingAs($rider)
            ->post(route('bookings.ratings.store', $pendingBooking), [
                'stars' => 5,
                'comment' => 'Trying to rate before trip completes',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('ratings', 0);

        ['booking' => $completedBooking, 'rider' => $rider2] = $this->createRideAndBooking('completed');

        // Unrelated user gets 403
        $stranger = User::factory()->create([
            'role' => 'rider',
            'student_id' => 'S999999',
            'phone' => '01999999999',
            'gender' => 'male',
            'home_area' => 'Mirpur',
        ]);

        $this->actingAs($stranger)
            ->post(route('bookings.ratings.store', $completedBooking), ['stars' => 1])
            ->assertStatus(403);

        // First rating succeeds, duplicate fails
        $this->actingAs($rider2)
            ->post(route('bookings.ratings.store', $completedBooking), ['stars' => 5])
            ->assertSessionHas('success');

        $this->actingAs($rider2)
            ->post(route('bookings.ratings.store', $completedBooking), ['stars' => 1])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('ratings', 1);
    }

    public function test_profile_shows_calculated_average_rating_and_enforces_contact_privacy(): void
    {
        ['driver' => $driver, 'rider' => $rider1, 'booking' => $b1] = $this->createRideAndBooking('completed');
        ['rider' => $rider2, 'booking' => $b2] = $this->createRideAndBooking('completed', $driver);

        $this->actingAs($rider1)
            ->withServerVariables(['REMOTE_ADDR' => '10.0.2.1'])
            ->post(route('bookings.ratings.store', $b1), [
                'stars' => 5,
                'comment' => 'Excellent driving!',
            ]);
        $this->actingAs($rider2)
            ->withServerVariables(['REMOTE_ADDR' => '10.0.2.2'])
            ->post(route('bookings.ratings.store', $b2), [
                'stars' => 4,
                'comment' => 'Good trip overall.',
            ]);

        $this->assertEquals(4.5, $driver->averageRating());
        $this->assertEquals(2, $driver->ratingCount());

        // Ride accessor also reflects real average rating
        $this->assertEquals(4.5, $b1->ride->fresh()->driver_rating);

        $this->actingAs($rider1)
            ->get(route('users.ratings', $driver))
            ->assertStatus(200)
            ->assertSee('4.50')
            ->assertSee('Excellent driving!')
            ->assertSee('Good trip overall.')
            ->assertDontSee($driver->phone); // Contact privacy preserved when no active booking
    }

    public function test_fraud_detection_flags_spam_url_and_excludes_from_average_until_admin_moderates(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'student_id' => 'ADM001',
            'phone' => '01711111111',
            'gender' => 'other',
            'home_area' => 'Badda',
        ]);

        ['driver' => $driver, 'rider' => $rider1, 'booking' => $b1] = $this->createRideAndBooking('completed');
        ['rider' => $rider2, 'booking' => $b2] = $this->createRideAndBooking('completed', $driver);

        // Legitimate 5-star rating
        $this->actingAs($rider1)->post(route('bookings.ratings.store', $b1), [
            'stars' => 5,
            'comment' => 'Great ride!',
        ]);

        // Suspicious 1-star rating with promotional spam URL
        $this->actingAs($rider2)->post(route('bookings.ratings.store', $b2), [
            'stars' => 1,
            'comment' => 'Visit http://scam-links.com for cheap rides!',
        ])->assertSessionHas('warning');

        $flagged = Rating::where('booking_id', $b2->id)->firstOrFail();
        $this->assertTrue($flagged->is_flagged);
        $this->assertSame('flagged', $flagged->moderation_status);
        $this->assertGreaterThanOrEqual(50, $flagged->fraud_score);

        // Excluded from average while flagged
        $this->assertEquals(5.0, $driver->averageRating());

        // Admin rejects the spam rating -> remains excluded
        $this->actingAs($admin)
            ->post(route('admin.ratings.reject', $flagged))
            ->assertSessionHas('success');

        $this->assertSame('rejected', $flagged->fresh()->moderation_status);
        $this->assertEquals(5.0, $driver->averageRating());

        // If admin approves a flagged rating instead, it counts toward average
        $this->actingAs($admin)
            ->post(route('admin.ratings.approve', $flagged))
            ->assertSessionHas('success');

        $this->assertSame('approved', $flagged->fresh()->moderation_status);
        $this->assertEquals(3.0, $driver->averageRating());
    }

    public function test_fraud_detection_flags_shared_ip_with_rapid_completion(): void
    {
        ['driver' => $driver, 'rider' => $rider1, 'booking' => $b1] = $this->createRideAndBooking('completed');
        // Second booking created just now (0 minutes ago -> rapid completion anomaly +30)
        ['rider' => $rider2, 'booking' => $b2] = $this->createRideAndBooking('completed', $driver, null, 0);

        // Rider 1 rates driver from IP 10.10.10.5
        $this->actingAs($rider1)
            ->withServerVariables(['REMOTE_ADDR' => '10.10.10.5'])
            ->post(route('bookings.ratings.store', $b1), [
                'stars' => 5,
                'comment' => 'Awesome driver!',
            ])
            ->assertSessionHas('success');

        // Rider 2 rates the SAME driver from the SAME IP 10.10.10.5 (+35) on a rapid booking (+30) -> 65 -> flagged
        $this->actingAs($rider2)
            ->withServerVariables(['REMOTE_ADDR' => '10.10.10.5'])
            ->post(route('bookings.ratings.store', $b2), [
                'stars' => 5,
                'comment' => 'Best driver ever!',
            ])
            ->assertSessionHas('warning');

        $flaggedIpRating = Rating::where('booking_id', $b2->id)->firstOrFail();
        $this->assertTrue($flaggedIpRating->is_flagged);
        $this->assertSame('flagged', $flaggedIpRating->moderation_status);
        $this->assertGreaterThanOrEqual(65, $flaggedIpRating->fraud_score);
    }

    public function test_dedicated_rate_page_works_for_driver_and_rider_and_enforces_access_rules(): void
    {
        ['driver' => $driver, 'rider' => $rider, 'booking' => $booking] = $this->createRideAndBooking('completed');

        // Bookings page shows Rate Driver for rider and Rate Rider for driver
        $this->actingAs($rider)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Rate Driver')
            ->assertDontSee('Rate...');

        $this->actingAs($driver)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Rate Rider')
            ->assertDontSee('Rate...');

        // Dedicated rate page renders for both participants
        $this->actingAs($rider)->get(route('bookings.ratings.create', $booking))
            ->assertOk()
            ->assertSee('Rate Your Driver')
            ->assertSee($driver->name);

        $this->actingAs($driver)->get(route('bookings.ratings.create', $booking))
            ->assertOk()
            ->assertSee('Rate Your Rider')
            ->assertSee($rider->name);

        // Stranger gets 403
        $stranger = User::factory()->create([
            'role' => 'rider',
            'student_id' => 'S888888',
            'phone' => '01888888888',
            'gender' => 'female',
            'home_area' => 'Banani',
        ]);
        $this->actingAs($stranger)->get(route('bookings.ratings.create', $booking))
            ->assertStatus(403);

        // Submitting rating redirects to bookings.index and updates badge
        $this->actingAs($rider)->post(route('bookings.ratings.store', $booking), [
            'stars' => 5,
            'comment' => 'On time, Safe driving',
        ])->assertRedirect(route('bookings.index'))
            ->assertSessionHas('success');

        $this->actingAs($rider)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('5.0 Rated')
            ->assertDontSee('Rate Driver');

        // Revisiting rate page after rating redirects with error
        $this->actingAs($rider)->get(route('bookings.ratings.create', $booking))
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error');

        // Uncompleted booking cannot open rate page
        ['booking' => $pendingBooking, 'rider' => $rider2] = $this->createRideAndBooking('confirmed');
        $this->actingAs($rider2)->get(route('bookings.ratings.create', $pendingBooking))
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('error');
    }
}
