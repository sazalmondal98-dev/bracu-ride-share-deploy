<?php

/**
 * Model: RideMatchLog (Module M2-1)
 *
 * What this file does:
 * Represents a smart ride matching request and its top-ranked outcome in `ride_match_logs`.
 *
 * Why it exists:
 * Tracks matching requests, top match scores, and result counts for M2-1 analytics
 * and debugging.
 *
 * How it connects with other modules:
 * - Optionally belongs to `User` (`user_id`).
 * - Optionally belongs to `Ride` (`top_ride_id` from Module M1-5).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RideMatchLog extends Model
{
    protected $fillable = [
        'user_id',
        'pickup_point',
        'destination',
        'preferred_date',
        'preferred_time',
        'top_ride_id',
        'top_score',
        'results_count',
    ];

    protected function casts(): array
    {
        return [
            'top_score'     => 'float',
            'results_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topRide(): BelongsTo
    {
        return $this->belongsTo(Ride::class, 'top_ride_id');
    }
}
