<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buddy extends Model
{
    protected $fillable = [
        'user_id',
        'buddy_user_id',
        'name',
        'phone',
        'pickup_area',
        'neighborhood_building',
        'is_trusted',
    ];

    protected function casts(): array
    {
        return [
            'is_trusted' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function buddyUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buddy_user_id');
    }

    public function squadMemberships(): HasMany
    {
        return $this->hasMany(SquadMember::class, 'buddy_id');
    }
}
