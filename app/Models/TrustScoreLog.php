<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrustScoreLog extends Model
{
    protected $fillable = [
        'user_id',
        'score',
        'tier',
        'is_verified_trusted',
        'completed_trips',
        'cancellation_rate',
        'average_rating',
        'complaints_count',
        'reason',
        'warning_message',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'is_verified_trusted' => 'boolean',
            'completed_trips' => 'integer',
            'cancellation_rate' => 'float',
            'average_rating' => 'float',
            'complaints_count' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
