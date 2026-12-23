<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{
    protected $fillable = [
        'booking_id',
        'ride_id',
        'rater_id',
        'ratee_id',
        'rater_role',
        'stars',
        'comment',
        'is_flagged',
        'fraud_score',
        'fraud_reasons',
        'moderation_status',
        'reviewed_by',
        'reviewed_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'stars' => 'integer',
            'is_flagged' => 'boolean',
            'fraud_score' => 'integer',
            'fraud_reasons' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function ride()
    {
        return $this->belongsTo(Ride::class);
    }

    public function rater()
    {
        return $this->belongsTo(User::class, 'rater_id');
    }

    public function ratee()
    {
        return $this->belongsTo(User::class, 'ratee_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('moderation_status', 'approved');
    }

    public function scopeFlagged(Builder $query): Builder
    {
        return $query->where('moderation_status', 'flagged');
    }
}
