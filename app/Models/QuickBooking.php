<?php

/**
 * Model: QuickBooking (Module M1-1)
 *
 * What this file does:
 * Represents a seat reservation stored in the `quick_bookings` table.
 *
 * Why it exists:
 * Records bookings made through the M1-1 Quick Booking flow (often triggered right
 * after a one-click favorite route search).
 *
 * How it connects with other modules:
 * - Belongs to `User` (the passenger).
 * - Belongs to `Ride` (from Module M1-5).
 * - Optionally belongs to `FavoriteRoute` (from Module M1-1).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuickBooking extends Model
{
    protected $fillable = [
        'user_id',
        'ride_id',
        'favorite_route_id',
        'seats_booked',
        'total_fare',
        'pickup_stop',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'seats_booked' => 'integer',
            'total_fare'   => 'float',
        ];
    }

    // Passenger who made the quick booking
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Ride that was booked (Module M1-5)
    public function ride(): BelongsTo
    {
        return $this->belongsTo(Ride::class);
    }

    // Optional favorite route used for one-click booking
    public function favoriteRoute(): BelongsTo
    {
        return $this->belongsTo(FavoriteRoute::class);
    }
}
