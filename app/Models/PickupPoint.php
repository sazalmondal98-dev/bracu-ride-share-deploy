<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PickupPoint extends Model
{
    protected $fillable = [
        'name',
        'area_id',
        'area',
        'landmark',
        'is_campus_gate',
    ];

    protected function casts(): array
    {
        return [
            'is_campus_gate' => 'boolean',
        ];
    }

    public function getDisplayLabelAttribute(): string
    {
        return "{$this->name} (" . ($this->areaRecord?->name ?? $this->area) . ')';
    }

    public function areaRecord()
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function rideStops()
    {
        return $this->hasMany(RideStop::class);
    }
}
