<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarpoolSquad extends Model
{
    protected $fillable = [
        'creator_id',
        'name',
        'neighborhood',
        'pickup_area',
        'destination',
        'description',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(SquadMember::class, 'squad_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(CommuteSchedule::class, 'squad_id');
    }
}
