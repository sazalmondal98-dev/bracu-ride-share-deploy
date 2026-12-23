<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Ride extends Model
{
    protected $fillable = [
        'driver_id',
        'schedule_id',
        'schedule_date',
        'vehicle_id',
        'origin_point_id',
        'destination_point_id',
        'departure_time',
        'total_seats',
        'available_seats',
        'same_gender_only',
        'fare_method',
        'price_per_seat',
        'distance_km',
        'fuel_efficiency_snapshot',
        'fuel_price_snapshot',
        'estimated_fuel_cost',
        'toll_cost',
        'total_non_profit_cost',
        'vehicle_summary',
        'status',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'departure_time' => 'datetime',
            'same_gender_only' => 'boolean',
            'schedule_date' => 'date',
            'confirmed_at' => 'datetime',
        ];
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function originPoint()
    {
        return $this->belongsTo(PickupPoint::class, 'origin_point_id');
    }

    public function destinationPoint()
    {
        return $this->belongsTo(PickupPoint::class, 'destination_point_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function schedule()
    {
        return $this->belongsTo(RideSchedule::class, 'schedule_id');
    }

    public function stops()
    {
        return $this->hasMany(RideStop::class)->orderBy('stop_order');
    }

    public function activeBookings()
    {
        return $this->hasMany(Booking::class)->whereIn('status', ['pending', 'confirmed']);
    }

    /**
     * Dynamic non-profit cost per passenger based on currently active seats (or projected with +1 rider).
     */
    public function currentPerSeatCost(int $additionalSeats = 0): float
    {
        if ($this->fare_method === 'driver_price') {
            return round((float) $this->attributes['price_per_seat'], 2);
        }

        $bookedSeats = (int) $this->bookings()->whereIn('status', ['pending', 'confirmed'])->sum('seats_booked');
        $divisor = max(1, $bookedSeats + $additionalSeats);

        return round((float) $this->total_non_profit_cost / $divisor, 2);
    }

    /**
     * Scope: only open future rides with at least 1 available seat.
     */
    public function scopeUpcomingAvailable(Builder $query): Builder
    {
        return $query
            ->with(['driver', 'vehicle', 'originPoint', 'destinationPoint'])
            ->where('status', 'open')
            ->where('available_seats', '>', 0)
            ->where('departure_time', '>', now());
    }

    public function getPickupPointAttribute(): string
    {
        return $this->originPoint?->name ?? 'Unknown Pickup';
    }

    public function getDestinationAttribute(): string
    {
        return $this->destinationPoint?->name ?? 'Unknown Destination';
    }

    public function getRideDateAttribute(): string
    {
        return $this->departure_time ? $this->departure_time->format('Y-m-d') : '';
    }

    public function getPricePerSeatAttribute($value): float
    {
        if (($this->attributes['fare_method'] ?? null) === 'driver_price' && $value !== null) {
            return round((float) $value, 2);
        }

        return $this->currentPerSeatCost(1);
    }

    public function getDriverNameAttribute(): string
    {
        return $this->driver?->name ?? 'BRACU Driver';
    }

    public function getDriverRatingAttribute(): float
    {
        if ($this->driver && $this->driver->ratingCount() > 0) {
            return $this->driver->averageRating();
        }

        return $this->driver && $this->driver->average_rating !== null
            ? (float) $this->driver->average_rating
            : 0.0;
    }

    public function getVehicleInfoAttribute(): string
    {
        return $this->vehicle_summary ?: 'Carpool Vehicle';
    }

    public function getVehiclePlateAttribute(): string
    {
        if ($this->vehicle?->plate_number) {
            return $this->vehicle->plate_number;
        }

        if ($this->vehicle_summary && preg_match('/Plate:\s*(.+)$/i', $this->vehicle_summary, $matches)) {
            return trim($matches[1]);
        }

        return 'Not Listed';
    }

    public function getDriverVerifiedAttribute(): bool
    {
        return (bool) ($this->driver?->isTrustedVerified() || $this->driver?->isApprovedDriver());
    }

    public function getGenderPreferenceAttribute(): string
    {
        if (!$this->same_gender_only) {
            return 'any';
        }

        return $this->driver?->gender ?? 'any';
    }

    public function getNearbyAreasAttribute(): array
    {
        $areas = array_filter([
            $this->originPoint?->area,
            $this->originPoint?->landmark,
        ]);

        return array_values(array_unique($areas));
    }
}
