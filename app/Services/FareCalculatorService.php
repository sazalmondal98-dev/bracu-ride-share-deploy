<?php

namespace App\Services;

use App\Models\Ride;
use App\Models\Vehicle;

class FareCalculatorService
{
    /**
     * Strictly non-profit cost calculation (0% driver profit margin).
     */
    public function calculate(
        float $distanceKm,
        float $fuelEfficiencyKmPerUnit,
        float $fuelPricePerUnit,
        float $tollCost = 0.0,
        int $passengerCount = 1,
        bool $includeDriverInSplit = false
    ): array {
        $distanceKm = max(0.1, $distanceKm);
        $fuelEfficiencyKmPerUnit = max(1.0, $fuelEfficiencyKmPerUnit);
        $fuelPricePerUnit = max(0.0, $fuelPricePerUnit);
        $tollCost = max(0.0, $tollCost);
        $passengerCount = max(1, $passengerCount);

        $fuelUnitsRequired = $distanceKm / $fuelEfficiencyKmPerUnit;
        $fuelCost = $fuelUnitsRequired * $fuelPricePerUnit;
        $totalNonProfitCost = $fuelCost + $tollCost;

        $splitDivisor = $includeDriverInSplit ? ($passengerCount + 1) : $passengerCount;
        $costPerPassenger = $totalNonProfitCost / max(1, $splitDivisor);

        return [
            'distance_km' => round($distanceKm, 2),
            'fuel_efficiency_km_per_unit' => round($fuelEfficiencyKmPerUnit, 2),
            'fuel_price_per_unit' => round($fuelPricePerUnit, 2),
            'fuel_units_required' => round($fuelUnitsRequired, 3),
            'fuel_cost_bdt' => round($fuelCost, 2),
            'toll_cost_bdt' => round($tollCost, 2),
            'total_non_profit_cost_bdt' => round($totalNonProfitCost, 2),
            'passenger_count' => $passengerCount,
            'split_divisor' => $splitDivisor,
            'cost_per_passenger_bdt' => round($costPerPassenger, 2),
            'driver_profit_bdt' => 0.00,
        ];
    }

    /**
     * Re-syncs all active bookings on a ride whenever passenger count or vehicle fuel profile changes
     * so every passenger pays an equal non-profit share.
     */
    public function recalculateRideBookingShares(Ride $ride): void
    {
        $activeBookings = $ride->bookings()->whereIn('status', ['pending', 'confirmed'])->get();
        if ($ride->fare_method === 'driver_price') {
            foreach ($activeBookings as $booking) {
                $booking->update([
                    'calculated_fare_share' => round((float) $ride->price_per_seat * $booking->seats_booked, 2),
                ]);
            }

            return;
        }

        $totalBookedSeats = (int) $activeBookings->sum('seats_booked');

        if ($totalBookedSeats <= 0) {
            return;
        }

        $costPerSeat = round((float) $ride->total_non_profit_cost / $totalBookedSeats, 2);

        foreach ($activeBookings as $booking) {
            $booking->update([
                'calculated_fare_share' => round($costPerSeat * $booking->seats_booked, 2),
            ]);
        }
    }

    /**
     * Module 1 Feature 2 requirement:
     * Changes to vehicle details (type, plate, seat capacity, color, fuel profile)
     * apply IMMEDIATELY to all future rides of that driver.
     */
    public function syncVehicleUpdatesToFutureRides(Vehicle $vehicle): int
    {
        $futureRides = Ride::where('vehicle_id', $vehicle->id)
            ->where('departure_time', '>', now())
            ->whereIn('status', ['open', 'full'])
            ->get();

        foreach ($futureRides as $ride) {
            $bookedSeats = (int) $ride->bookings()->whereIn('status', ['pending', 'confirmed'])->sum('seats_booked');
            $newAvailable = max(0, $vehicle->seat_capacity - $bookedSeats);

            $calc = $this->calculate(
                (float) $ride->distance_km,
                (float) $vehicle->fuel_efficiency_km_per_unit,
                (float) $vehicle->fuel_price_per_unit,
                (float) $ride->toll_cost,
                max(1, $bookedSeats)
            );

            $ride->update([
                'total_seats' => $vehicle->seat_capacity,
                'available_seats' => $newAvailable,
                'status' => $newAvailable === 0 ? 'full' : 'open',
                'fuel_efficiency_snapshot' => $vehicle->fuel_efficiency_km_per_unit,
                'fuel_price_snapshot' => $vehicle->fuel_price_per_unit,
                'estimated_fuel_cost' => $calc['fuel_cost_bdt'],
                'total_non_profit_cost' => $calc['total_non_profit_cost_bdt'],
                'vehicle_summary' => $vehicle->summary,
            ]);

            $this->recalculateRideBookingShares($ride);

            if (class_exists(NotificationService::class) && \Illuminate\Support\Facades\Schema::hasTable('system_notifications')) {
                app(NotificationService::class)->notifyRideChanged(
                    $ride,
                    "Driver updated vehicle details ({$vehicle->summary})"
                );
            }
        }

        return $futureRides->count();
    }
}
