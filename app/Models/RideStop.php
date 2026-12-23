<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RideStop extends Model
{
    protected $fillable = ['ride_id', 'pickup_point_id', 'stop_order'];

    public function ride()
    {
        return $this->belongsTo(Ride::class);
    }

    public function pickupPoint()
    {
        return $this->belongsTo(PickupPoint::class);
    }
}