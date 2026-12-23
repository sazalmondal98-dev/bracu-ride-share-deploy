<?php

/**
 * Model: FavoriteRoute (Module M1-1)
 *
 * What this file does:
 * Represents a user's saved frequent commute route in the `favorite_routes` table.
 *
 * Why it exists:
 * Enables students to store regular pickup/destination pairs so they can run
 * one-click ride searches and quick bookings.
 *
 * How it connects with other modules:
 * - Belongs to `User`.
 * - Has many `QuickBooking` records when users book from this saved route.
 * - Used by `FavoriteRouteService` (M1-1) and `RideSearchService` (M1-5).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FavoriteRoute extends Model
{
    protected $fillable = [
        'user_id',
        'label',
        'pickup_point',
        'destination',
        'preferred_time',
        'preferred_gender',
        'default_seats',
    ];

    protected function casts(): array
    {
        return [
            'default_seats' => 'integer',
        ];
    }

    // Owner of this favorite route
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Quick bookings made using this saved route
    public function quickBookings(): HasMany
    {
        return $this->hasMany(QuickBooking::class);
    }
}
