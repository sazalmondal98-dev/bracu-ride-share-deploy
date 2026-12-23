<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SquadMember extends Model
{
    protected $fillable = [
        'squad_id',
        'buddy_id',
        'user_id',
        'member_name',
        'member_phone',
        'role',
        'status',
        'invited_at',
    ];

    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
        ];
    }

    public function squad(): BelongsTo
    {
        return $this->belongsTo(CarpoolSquad::class, 'squad_id');
    }

    public function buddy(): BelongsTo
    {
        return $this->belongsTo(Buddy::class, 'buddy_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
