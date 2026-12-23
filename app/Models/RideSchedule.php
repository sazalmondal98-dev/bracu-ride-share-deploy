<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RideSchedule extends Model
{
    protected $fillable = [
        'driver_id',
        'start_date',
        'end_date',
        'departure_time',
        'weekdays',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'weekdays' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function rides()
    {
        return $this->hasMany(Ride::class, 'schedule_id');
    }
}