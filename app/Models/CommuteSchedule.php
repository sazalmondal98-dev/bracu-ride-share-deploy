<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommuteSchedule extends Model
{
    protected $fillable = [
        'squad_id',
        'user_id',
        'day_of_week',
        'departure_time',
        'return_time',
        'pickup_point',
        'destination',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function squad(): BelongsTo
    {
        return $this->belongsTo(CarpoolSquad::class, 'squad_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
