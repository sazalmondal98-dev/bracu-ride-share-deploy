<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'booking_id',
        'ride_id',
        'type',
        'amount',
        'base_fare',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'base_fare' => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function ride()
    {
        return $this->belongsTo(Ride::class);
    }
}
