<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FareLedger extends Model
{
    protected $fillable = [
        'booking_id',
        'ride_id',
        'driver_id',
        'rider_id',
        'total_fare',
        'individual_amount',
        'owed_by_user_id',
        'owed_to_user_id',
        'payment_status',
        'payment_method',
        'payment_reference',
        'sender_phone',
        'settled_by_user_id',
        'settled_at',
    ];

    public function receiptNumber(): string
    {
        return 'BRS-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    protected function casts(): array
    {
        return ['settled_at' => 'datetime'];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function ride()
    {
        return $this->belongsTo(Ride::class);
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function rider()
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function settledBy()
    {
        return $this->belongsTo(User::class, 'settled_by_user_id');
    }
}