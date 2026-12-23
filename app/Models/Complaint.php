<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    public const REASONS = [
        'Unsafe Driving',
        'Harassment or Misconduct',
        'No-Show / Sudden Cancellation',
        'Overcharging / Non-Profit Violation',
        'Fake Identity or Vehicle Mismatch',
        'Other Safety Concern',
    ];

    protected $fillable = [
        'reporter_id',
        'reported_user_id',
        'booking_id',
        'reason',
        'description',
        'status',
        'resolution_action',
        'resolution_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function actionLogs(): HasMany
    {
        return $this->hasMany(AdminActionLog::class);
    }
}
