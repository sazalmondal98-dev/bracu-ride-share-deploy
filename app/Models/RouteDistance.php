<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RouteDistance extends Model
{
    protected $fillable = [
        'from_point_id',
        'to_point_id',
        'distance_km',
        'default_toll_bdt',
    ];

    public function fromPoint()
    {
        return $this->belongsTo(PickupPoint::class, 'from_point_id');
    }

    public function toPoint()
    {
        return $this->belongsTo(PickupPoint::class, 'to_point_id');
    }

    /**
     * Find distance between two points in either direction.
     */
    public static function findBetween(int $pointA, int $pointB): ?self
    {
        return self::where(function ($q) use ($pointA, $pointB) {
            $q->where('from_point_id', $pointA)->where('to_point_id', $pointB);
        })->orWhere(function ($q) use ($pointA, $pointB) {
            $q->where('from_point_id', $pointB)->where('to_point_id', $pointA);
        })->first();
    }
}
