<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'model_name',
        'plate_number',
        'seat_capacity',
        'color',
        'fuel_type',
        'fuel_efficiency_km_per_unit',
        'fuel_price_per_unit',
    ];

    public const DEFAULT_FUEL_PRICES = [
        'octane' => 135.00,
        'petrol' => 130.00,
        'diesel' => 109.00,
        'cng'    => 43.00,
        'hybrid' => 135.00,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rides()
    {
        return $this->hasMany(Ride::class);
    }

    public function getSummaryAttribute(): string
    {
        $model = $this->model_name ? "{$this->model_name} ({$this->type})" : $this->type;
        return "{$this->color} {$model} • Plate: {$this->plate_number}";
    }
}
