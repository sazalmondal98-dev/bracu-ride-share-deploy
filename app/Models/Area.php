<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    protected $fillable = ['name'];

    public function pickupPoints()
    {
        return $this->hasMany(PickupPoint::class);
    }
}