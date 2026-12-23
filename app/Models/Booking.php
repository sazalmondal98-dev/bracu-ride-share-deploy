<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'ride_id',
        'rider_id',
        'pickup_point_id',
        'seats_booked',
        'distance_km',
        'calculated_fare_share',
        'loyalty_benefit_type',
        'loyalty_discount_amount',
        'cashback_awarded',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'calculated_fare_share' => 'float',
            'loyalty_discount_amount' => 'float',
            'cashback_awarded' => 'float',
        ];
    }

    public function ride()
    {
        return $this->belongsTo(Ride::class);
    }

    public function rider()
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function pickupPoint()
    {
        return $this->belongsTo(PickupPoint::class, 'pickup_point_id');
    }

    public function fareLedger()
    {
        return $this->hasOne(FareLedger::class);
    }

    public function loyaltyTransactions()
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function netFareShare(): float
    {
        return round(max(0.0, (float) $this->calculated_fare_share - (float) $this->loyalty_discount_amount), 2);
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function ratingBy(User $user): ?Rating
    {
        if ($this->relationLoaded('ratings')) {
            return $this->ratings->firstWhere('rater_id', $user->id);
        }

        return $this->ratings()->where('rater_id', $user->id)->first();
    }
}
