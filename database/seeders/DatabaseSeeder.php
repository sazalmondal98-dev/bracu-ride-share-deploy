<?php

namespace Database\Seeders;

use App\Models\AdminActionLog;
use App\Models\Area;
use App\Models\Booking;
use App\Models\Buddy;
use App\Models\CarpoolSquad;
use App\Models\CommuteSchedule;
use App\Models\Complaint;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\RideStop;
use App\Models\RouteDistance;
use App\Models\SquadMember;
use App\Models\SystemNotification;
use App\Models\User;
use App\Models\UserPaymentMethod;
use App\Models\Vehicle;
use App\Services\FareCalculatorService;
use App\Services\FareLedgerService;
use App\Services\TrustScoreService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Predefined Areas & BRACU Pickup Points / Campus Gates (No GPS required)
        $areaNames = [
            'Dhanmondi',
            'Uttara',
            'Mirpur',
            'Gulshan',
            'Banani',
            'Bashundhara',
            'Mohammadpur',
            'Merul Badda',
        ];

        $areas = [];
        foreach ($areaNames as $areaName) {
            $areas[$areaName] = $this->findOrCreateArea($areaName);
        }

        // Backfill any legacy pickup points that do not have an area_id yet
        PickupPoint::whereNull('area_id')->get()->each(function (PickupPoint $point) use (&$areas): void {
            $name = trim((string) $point->area);
            if ($name === '') {
                return;
            }
            $areas[$name] ??= $this->findOrCreateArea($name);
            $point->update([
                'area_id' => $areas[$name]->id,
                'area' => $areas[$name]->name,
            ]);
        });

        $pointDefinitions = [
            'dhanmondi' => ['Dhanmondi 27 (Rapa Plaza)', 'Dhanmondi', 'Opposite Rapa Plaza', false],
            'uttara' => ['Uttara Sector 7 (Jashimuddin)', 'Uttara', 'Jashimuddin Mor', false],
            'mirpur' => ['Mirpur 10 Circle', 'Mirpur', 'Metro Station Gate B', false],
            'gulshan' => ['Gulshan 2 Circle', 'Gulshan', 'DCC Market Corner', false],
            'banani' => ['Banani Road 11', 'Banani', 'Bridge Entrance', false],
            'bashundhara' => ['Bashundhara R/A Main Gate', 'Bashundhara', 'Apollo Link Road', false],
            'mohammadpur' => ['Mohammadpur Town Hall', 'Mohammadpur', 'Asad Avenue', false],
            'bracu_main' => ['BRACU Merul Badda Main Gate', 'Merul Badda', 'Kha 224 Pragati Sarani', true],
            'bracu_gate2' => ['BRACU Gate 2 (South)', 'Merul Badda', 'Hatirjheel Link Side', true],
        ];

        $points = [];
        foreach ($pointDefinitions as $key => [$name, $areaName, $landmark, $isCampusGate]) {
            $area = $areas[$areaName];
            $existing = PickupPoint::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

            if ($existing) {
                $existing->update([
                    'area_id' => $area->id,
                    'area' => $area->name,
                    'landmark' => $landmark,
                    'is_campus_gate' => $isCampusGate,
                ]);
                $points[$key] = $existing->fresh();
            } else {
                $points[$key] = PickupPoint::create([
                    'name' => $name,
                    'area_id' => $area->id,
                    'area' => $area->name,
                    'landmark' => $landmark,
                    'is_campus_gate' => $isCampusGate,
                ]);
            }
        }

        // 2. Predefined Distance Matrix & Standard Tolls (BDT)
        $routes = [
            ['dhanmondi', 'bracu_main', 11.4, 0],
            ['dhanmondi', 'bracu_gate2', 11.1, 0],
            ['uttara', 'bracu_main', 15.8, 80],    // Elevated Expressway optional toll
            ['uttara', 'bracu_gate2', 16.2, 80],
            ['mirpur', 'bracu_main', 13.5, 0],
            ['mirpur', 'bracu_gate2', 13.9, 0],
            ['gulshan', 'bracu_main', 4.6, 0],
            ['gulshan', 'bracu_gate2', 4.9, 0],
            ['banani', 'bracu_main', 6.2, 0],
            ['bashundhara', 'bracu_main', 7.8, 0],
            ['mohammadpur', 'bracu_main', 12.6, 0],
        ];

        foreach ($routes as [$from, $to, $km, $toll]) {
            RouteDistance::updateOrCreate(
                [
                    'from_point_id' => $points[$from]->id,
                    'to_point_id' => $points[$to]->id,
                ],
                [
                    'distance_km' => $km,
                    'default_toll_bdt' => $toll,
                ]
            );
        }

        // 3. Demo Users (Admin, Approved Driver, Pending Driver, Rider)
        $admin = User::firstOrCreate(
            ['email' => 'admin@bracu.ac.bd'],
            [
                'name' => 'BRACU System Admin',
                'student_id' => 'ADMIN001',
                'phone' => '01700000001',
                'gender' => 'male',
                'home_area' => 'Merul Badda',
                'role' => 'admin',
                'driver_status' => 'not_applicable',
                'email_verified_at' => now(),
                'password' => 'password123',
            ]
        );

        $approvedDriver = User::firstOrCreate(
            ['email' => 'sazal.driver@g.bracu.ac.bd'],
            [
                'name' => 'Sazal Mondal',
                'student_id' => '22201617',
                'phone' => '01711223344',
                'gender' => 'male',
                'home_area' => 'Uttara',
                'role' => 'driver',
                'license_number' => 'DL-DHK-2024-88912',
                'driver_status' => 'approved',
                'emergency_contact_name' => 'Rashed Mondal',
                'emergency_contact_phone' => '01711009988',
                'emergency_contact_relation' => 'Sibling',
                'email_verified_at' => now(),
                'password' => 'password123',
            ]
        );

        $driverVehicle = Vehicle::firstOrCreate(
            ['user_id' => $approvedDriver->id],
            [
                'type' => 'Sedan',
                'model_name' => 'Toyota Corolla Axio',
                'plate_number' => 'DHAKA METRO-GA 34-8912',
                'seat_capacity' => 3,
                'color' => 'Pearl White',
                'fuel_type' => 'octane',
                'fuel_efficiency_km_per_unit' => 12.5,
                'fuel_price_per_unit' => 135.00,
            ]
        );

        $pendingDriver = User::firstOrCreate(
            ['email' => 'nafis.driver@g.bracu.ac.bd'],
            [
                'name' => 'Nafisur Rahman Nafis',
                'student_id' => '23301055',
                'phone' => '01822334455',
                'gender' => 'male',
                'home_area' => 'Dhanmondi',
                'role' => 'driver',
                'license_number' => 'DL-DHK-2025-44109',
                'driver_status' => 'pending',
                'email_verified_at' => now(),
                'password' => 'password123',
            ]
        );

        Vehicle::firstOrCreate(
            ['user_id' => $pendingDriver->id],
            [
                'type' => 'Hatchback',
                'model_name' => 'Honda Fit Hybrid',
                'plate_number' => 'DHAKA METRO-GA 41-2201',
                'seat_capacity' => 3,
                'color' => 'Silver',
                'fuel_type' => 'hybrid',
                'fuel_efficiency_km_per_unit' => 18.0,
                'fuel_price_per_unit' => 135.00,
            ]
        );

        $rider = User::firstOrCreate(
            ['email' => 'lamisa.rider@g.bracu.ac.bd'],
            [
                'name' => 'Lamisa Raisa Amin',
                'student_id' => '23201362',
                'phone' => '01933445566',
                'gender' => 'female',
                'home_area' => 'Uttara',
                'same_gender_only' => false,
                'role' => 'rider',
                'driver_status' => 'not_applicable',
                'emergency_contact_name' => 'Farhana Amin',
                'emergency_contact_phone' => '01715556677',
                'emergency_contact_relation' => 'Parent',
                'emergency_contact_email' => 'farhana.amin@example.com',
                'email_verified_at' => now(),
                'password' => 'password123',
            ]
        );

        UserPaymentMethod::firstOrCreate(
            ['user_id' => $approvedDriver->id],
            [
                'method' => 'bkash',
                'wallet_identifier' => '01711223344',
            ]
        );

        UserPaymentMethod::firstOrCreate(
            ['user_id' => $rider->id],
            [
                'method' => 'cash_on_hand',
                'wallet_identifier' => null,
            ]
        );

        // 4. Sample Future Rides, Ordered Stops, Active/Pending Bookings & Completed Fare Ledger
        $calcService = app(FareCalculatorService::class);
        $ledgerService = app(FareLedgerService::class);
        $trustScoreService = app(TrustScoreService::class);

        $uttaraRide = $this->ensureFutureRide(
            $approvedDriver,
            $driverVehicle,
            $points['uttara'],
            $points['bracu_main'],
            [$points['uttara']->id, $points['banani']->id],
            15.8,
            80.0,
            now()->addDays(1)->setTime(8, 0),
            $calcService
        );

        $this->ensureBooking(
            $uttaraRide,
            $rider,
            $points['uttara'],
            'confirmed',
            $calcService
        );

        $gulshanRide = $this->ensureFutureRide(
            $approvedDriver,
            $driverVehicle,
            $points['gulshan'],
            $points['bracu_main'],
            [$points['gulshan']->id, $points['banani']->id],
            4.6,
            0.0,
            now()->addDays(2)->setTime(9, 15),
            $calcService
        );

        // Ensure at least one pending booking exists on a future ride so the driver can demo Accept / Decline
        $hasPendingBooking = Booking::where('status', 'pending')
            ->whereHas('ride', fn ($q) => $q->where('driver_id', $approvedDriver->id)->where('departure_time', '>', now()))
            ->exists();

        if (!$hasPendingBooking) {
            $this->ensureBooking(
                $gulshanRide,
                $rider,
                $points['gulshan'],
                'pending',
                $calcService
            );
        }

        // Additional future open ride with full seat availability
        $this->ensureFutureRide(
            $approvedDriver,
            $driverVehicle,
            $points['dhanmondi'],
            $points['bracu_gate2'],
            [$points['dhanmondi']->id],
            11.1,
            0.0,
            now()->addDays(3)->setTime(10, 0),
            $calcService
        );

        // Past Completed Ride & Booking + Real FareLedger generation via FareLedgerService
        $hasCompletedRide = Ride::where('driver_id', $approvedDriver->id)
            ->where('status', 'completed')
            ->exists();

        if (!$hasCompletedRide) {
            $dhanmondiCalc = $calcService->calculate(
                11.4,
                (float) $driverVehicle->fuel_efficiency_km_per_unit,
                (float) $driverVehicle->fuel_price_per_unit,
                0.0,
                1
            );

            $pastRide = Ride::create([
                'driver_id' => $approvedDriver->id,
                'vehicle_id' => $driverVehicle->id,
                'origin_point_id' => $points['dhanmondi']->id,
                'destination_point_id' => $points['bracu_main']->id,
                'departure_time' => now()->subDays(3)->setTime(8, 30),
                'total_seats' => $driverVehicle->seat_capacity,
                'available_seats' => max(0, $driverVehicle->seat_capacity - 1),
                'same_gender_only' => false,
                'fare_method' => 'equal_split',
                'distance_km' => 11.4,
                'fuel_efficiency_snapshot' => $driverVehicle->fuel_efficiency_km_per_unit,
                'fuel_price_snapshot' => $driverVehicle->fuel_price_per_unit,
                'estimated_fuel_cost' => $dhanmondiCalc['fuel_cost_bdt'],
                'toll_cost' => 0.0,
                'total_non_profit_cost' => $dhanmondiCalc['total_non_profit_cost_bdt'],
                'vehicle_summary' => $driverVehicle->summary,
                'status' => 'completed',
            ]);

            RideStop::firstOrCreate(
                ['ride_id' => $pastRide->id, 'pickup_point_id' => $points['dhanmondi']->id],
                ['stop_order' => 1]
            );

            Booking::create([
                'ride_id' => $pastRide->id,
                'rider_id' => $rider->id,
                'pickup_point_id' => $points['dhanmondi']->id,
                'seats_booked' => 1,
                'distance_km' => 11.4,
                'calculated_fare_share' => $dhanmondiCalc['cost_per_passenger_bdt'],
                'status' => 'completed',
            ]);
        }

        // Ensure all completed rides have real FareLedger records via FareLedgerService (idempotent)
        Ride::where('driver_id', $approvedDriver->id)
            ->where('status', 'completed')
            ->get()
            ->each(function (Ride $completedRide) use ($ledgerService): void {
                $ledgerService->recordCompletedRide($completedRide);
            });

        // 5. Idempotent M1-4: Carpool Squad & Trusted Buddy Management
        $riderBuddy = Buddy::firstOrCreate(
            ['user_id' => $rider->id, 'buddy_user_id' => $approvedDriver->id],
            [
                'name' => $approvedDriver->name,
                'phone' => $approvedDriver->phone,
                'pickup_area' => 'Uttara Sector 7 (Jashimuddin)',
                'neighborhood_building' => 'Sector 7, Road 12, House 18',
                'is_trusted' => true,
            ]
        );

        Buddy::firstOrCreate(
            ['user_id' => $approvedDriver->id, 'buddy_user_id' => $rider->id],
            [
                'name' => $rider->name,
                'phone' => $rider->phone,
                'pickup_area' => 'Uttara Sector 7 (Jashimuddin)',
                'neighborhood_building' => 'Sector 7, Road 12, House 20',
                'is_trusted' => true,
            ]
        );

        $squad = CarpoolSquad::firstOrCreate(
            ['creator_id' => $rider->id, 'name' => 'Uttara Sector 7 Morning Crew'],
            [
                'neighborhood' => 'Uttara Sector 7, Road 12',
                'pickup_area' => 'Uttara Sector 7 (Jashimuddin)',
                'destination' => 'BRACU Merul Badda Main Gate',
                'description' => 'Private neighborhood squad for Sun–Thu 8:00 AM campus commutes.',
            ]
        );

        SquadMember::firstOrCreate(
            ['squad_id' => $squad->id, 'user_id' => $rider->id],
            [
                'member_name' => $rider->name,
                'member_phone' => $rider->phone,
                'role' => 'leader',
                'status' => 'accepted',
                'invited_at' => now()->subDays(2),
            ]
        );

        SquadMember::firstOrCreate(
            ['squad_id' => $squad->id, 'user_id' => $approvedDriver->id],
            [
                'buddy_id' => $riderBuddy->id,
                'member_name' => $approvedDriver->name,
                'member_phone' => $approvedDriver->phone,
                'role' => 'member',
                'status' => 'accepted',
                'invited_at' => now()->subDays(2),
            ]
        );

        CommuteSchedule::firstOrCreate(
            ['squad_id' => $squad->id, 'user_id' => $rider->id, 'day_of_week' => 'Sun–Thu'],
            [
                'departure_time' => '08:00',
                'return_time' => '15:30',
                'pickup_point' => 'Uttara Sector 7 (Jashimuddin)',
                'destination' => 'BRACU Merul Badda Main Gate',
                'notes' => 'Meet near Jashimuddin Mor bus bay 5 minutes early.',
                'is_active' => true,
            ]
        );

        // 7. Idempotent M2-5: In-System Notifications
        if (!SystemNotification::where('user_id', $admin->id)->where('title', 'Pending Driver Application')->exists()) {
            SystemNotification::notify(
                $admin->id,
                'Pending Driver Application',
                'Nafisur Rahman Nafis (ID: 23301055) is awaiting license & vehicle approval.',
                'warning',
                'admin_action'
            );
        }

        if (!SystemNotification::where('user_id', $rider->id)->where('title', 'Ride Request Accepted')->exists()) {
            SystemNotification::notify(
                $rider->id,
                'Ride Request Accepted',
                'Sazal Mondal accepted your seat request for Uttara Sector 7 → BRACU Merul Badda Main Gate.',
                'success',
                'acceptance',
                $uttaraRide->id,
                true,
                7
            );
        }

        // 8. Idempotent M3-5: Admin Action Log & Sample Complaint
        AdminActionLog::firstOrCreate(
            [
                'admin_id' => $admin->id,
                'target_user_id' => $approvedDriver->id,
                'action' => 'approve_driver',
            ],
            [
                'target_user_name' => $approvedDriver->name,
                'target_user_student_id' => $approvedDriver->student_id,
                'reason' => 'Initial driver license and Toyota Corolla Axio registration verified.',
                'acted_at' => now()->subDays(5),
            ]
        );

        $activeBooking = Booking::where('ride_id', $uttaraRide->id)
            ->where('rider_id', $rider->id)
            ->first();

        if ($activeBooking) {
            Complaint::firstOrCreate(
                [
                    'reporter_id' => $rider->id,
                    'reported_user_id' => $pendingDriver->id,
                    'booking_id' => $activeBooking->id,
                ],
                [
                    'reason' => 'No-Show / Sudden Cancellation',
                    'description' => 'Sample pending report for admin review demonstration: rider waited 15 minutes at pickup stop without prior notice.',
                    'status' => 'pending',
                ]
            );
        }

        // 8. Sync M3-3 Trust Scores from live trip & complaint records
        foreach ([$approvedDriver, $pendingDriver, $rider] as $user) {
            $trustScoreService->recalculateForUser($user->fresh(), 'seeder_sync');
        }
    }

    private function findOrCreateArea(string $name): Area
    {
        $normalized = trim($name);

        return Area::whereRaw('LOWER(name) = ?', [mb_strtolower($normalized)])->first()
            ?? Area::create(['name' => $normalized]);
    }

    private function ensureFutureRide(
        User $driver,
        Vehicle $vehicle,
        PickupPoint $origin,
        PickupPoint $destination,
        array $stopPointIds,
        float $distanceKm,
        float $tollCost,
        $departureTime,
        FareCalculatorService $calcService
    ): Ride {
        $existing = Ride::where('driver_id', $driver->id)
            ->where('origin_point_id', $origin->id)
            ->where('destination_point_id', $destination->id)
            ->where('departure_time', '>', now())
            ->whereIn('status', ['open', 'full'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $calc = $calcService->calculate(
            $distanceKm,
            (float) $vehicle->fuel_efficiency_km_per_unit,
            (float) $vehicle->fuel_price_per_unit,
            $tollCost,
            1
        );

        $ride = Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $origin->id,
            'destination_point_id' => $destination->id,
            'departure_time' => $departureTime,
            'total_seats' => $vehicle->seat_capacity,
            'available_seats' => $vehicle->seat_capacity,
            'same_gender_only' => false,
            'fare_method' => 'equal_split',
            'distance_km' => $calc['distance_km'],
            'fuel_efficiency_snapshot' => $vehicle->fuel_efficiency_km_per_unit,
            'fuel_price_snapshot' => $vehicle->fuel_price_per_unit,
            'estimated_fuel_cost' => $calc['fuel_cost_bdt'],
            'toll_cost' => $calc['toll_cost_bdt'],
            'total_non_profit_cost' => $calc['total_non_profit_cost_bdt'],
            'vehicle_summary' => $vehicle->summary,
            'status' => 'open',
        ]);

        foreach ($stopPointIds as $index => $pickupPointId) {
            RideStop::firstOrCreate(
                ['ride_id' => $ride->id, 'pickup_point_id' => $pickupPointId],
                ['stop_order' => $index + 1]
            );
        }

        return $ride;
    }

    private function ensureBooking(
        Ride $ride,
        User $rider,
        PickupPoint $pickupPoint,
        string $status,
        FareCalculatorService $calcService
    ): void {
        $hasActiveOnRide = Booking::where('ride_id', $ride->id)
            ->where('rider_id', $rider->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($hasActiveOnRide || $ride->available_seats < 1) {
            return;
        }

        Booking::create([
            'ride_id' => $ride->id,
            'rider_id' => $rider->id,
            'pickup_point_id' => $pickupPoint->id,
            'seats_booked' => 1,
            'distance_km' => $ride->distance_km,
            'calculated_fare_share' => $ride->currentPerSeatCost(1),
            'status' => $status,
        ]);

        $ride->available_seats = max(0, $ride->available_seats - 1);
        $ride->status = $ride->available_seats === 0 ? 'full' : 'open';
        $ride->save();

        $calcService->recalculateRideBookingShares($ride);
    }
}
