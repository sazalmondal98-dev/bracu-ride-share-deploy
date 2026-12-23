<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RideSafetyShare extends Model
{
    protected $fillable = [
        'user_id',
        'booking_id',
        'ride_id',
        'contact_name',
        'contact_phone',
        'contact_relation',
        'driver_name',
        'driver_verified',
        'vehicle_plate',
        'vehicle_summary',
        'route_summary',
        'departure_time',
        'share_token',
        'shared_message',
        'shared_at',
    ];

    protected function casts(): array
    {
        return [
            'driver_verified' => 'boolean',
            'departure_time' => 'datetime',
            'shared_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function ride(): BelongsTo
    {
        return $this->belongsTo(Ride::class);
    }
}
