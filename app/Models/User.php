<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'student_id',
        'phone',
        'gender',
        'home_area',
        'same_gender_only',
        'role',
        'license_number',
        'driver_status',
        'rejection_reason',
        'email_verified_at',
        'verification_token',
        'password',
        'trust_score',
        'trust_tier',
        'is_verified_trusted',
        'completed_trips_count',
        'cancelled_trips_count',
        'cancellation_rate',
        'average_rating',
        'ratings_count',
        'complaints_count',
        'trust_warning_message',
        'trust_restricted_at',
        'loyalty_preference',
        'loyalty_cashback_balance',
        'trust_evaluated_at',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relation',
        'emergency_contact_email',
        'account_status',
        'warning_count',
        'suspended_until',
        'status_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'verification_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'same_gender_only' => 'boolean',
            'trust_score' => 'float',
            'is_verified_trusted' => 'boolean',
            'completed_trips_count' => 'integer',
            'cancelled_trips_count' => 'integer',
            'cancellation_rate' => 'float',
            'average_rating' => 'float',
            'ratings_count' => 'integer',
            'complaints_count' => 'integer',
            'trust_restricted_at' => 'datetime',
            'loyalty_cashback_balance' => 'float',
            'trust_evaluated_at' => 'datetime',
            'suspended_until' => 'datetime',
            'warning_count' => 'integer',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDriver(): bool
    {
        return $this->role === 'driver';
    }

    public function isRider(): bool
    {
        return $this->role === 'rider';
    }

    public function isApprovedDriver(): bool
    {
        return $this->isDriver() && $this->driver_status === 'approved';
    }

    public function isEmailVerified(): bool
    {
        return !is_null($this->email_verified_at);
    }

    public function hasEmergencyContact(): bool
    {
        return !empty($this->emergency_contact_name) && !empty($this->emergency_contact_phone);
    }

    public function isRemoved(): bool
    {
        return $this->account_status === 'removed';
    }

    public function isCurrentlySuspended(): bool
    {
        if ($this->account_status !== 'suspended') {
            return false;
        }

        if ($this->suspended_until && $this->suspended_until->isPast()) {
            return false;
        }

        return true;
    }

    public function isWarned(): bool
    {
        return $this->account_status === 'warned' || $this->warning_count > 0;
    }

    public function vehicle()
    {
        return $this->hasOne(Vehicle::class);
    }

    public function ridesAsDriver()
    {
        return $this->hasMany(Ride::class, 'driver_id');
    }

    public function bookingsAsRider()
    {
        return $this->hasMany(Booking::class, 'rider_id');
    }

    public function systemNotifications()
    {
        return $this->hasMany(SystemNotification::class)->latest();
    }

    public function paymentMethod()
    {
        return $this->hasOne(UserPaymentMethod::class);
    }

    public function fareLedgersAsDriver()
    {
        return $this->hasMany(FareLedger::class, 'driver_id');
    }

    public function fareLedgersAsRider()
    {
        return $this->hasMany(FareLedger::class, 'rider_id');
    }

    public function trustScoreLogs()
    {
        return $this->hasMany(TrustScoreLog::class)->latest();
    }

    public function loyaltyTransactions()
    {
        return $this->hasMany(LoyaltyTransaction::class)->latest();
    }

    public function isTrustedVerified(): bool
    {
        return (bool) $this->is_verified_trusted;
    }

    public function isTrustWarned(): bool
    {
        return $this->trust_tier === 'warned';
    }

    public function isTrustRestricted(): bool
    {
        return $this->trust_tier === 'restricted' || !is_null($this->trust_restricted_at);
    }

    public function isLoyalClient(): bool
    {
        return !$this->isTrustRestricted()
            && (int) $this->completed_trips_count >= (int) config('trust.loyalty.min_completed_trips', 3)
            && (float) $this->trust_score >= (float) config('trust.loyalty.min_trust_score', 75.0);
    }

    public function canViewPaymentDetailsOf(User $other): bool
    {
        if ($this->id === $other->id) {
            return true;
        }

        $asRider = Booking::where('rider_id', $this->id)
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereHas('ride', fn ($query) => $query->where('driver_id', $other->id))
            ->exists();

        if ($asRider) {
            return true;
        }

        return Booking::where('rider_id', $other->id)
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereHas('ride', fn ($query) => $query->where('driver_id', $this->id))
            ->exists();
    }

    public function favoriteRoutes()
    {
        return $this->hasMany(FavoriteRoute::class);
    }

    public function quickBookings()
    {
        return $this->hasMany(QuickBooking::class);
    }

    public function buddies()
    {
        return $this->hasMany(Buddy::class);
    }

    public function carpoolSquads()
    {
        return $this->hasMany(CarpoolSquad::class, 'creator_id');
    }

    public function squadMemberships()
    {
        return $this->hasMany(SquadMember::class, 'user_id');
    }

    public function rideSafetyShares()
    {
        return $this->hasMany(RideSafetyShare::class)->latest('shared_at');
    }

    public function complaintsFiled()
    {
        return $this->hasMany(Complaint::class, 'reporter_id')->latest();
    }

    public function complaintsReceived()
    {
        return $this->hasMany(Complaint::class, 'reported_user_id')->latest();
    }

    public function adminActionLogs()
    {
        return $this->hasMany(AdminActionLog::class, 'admin_id')->latest('acted_at');
    }

    public function receivedAdminActions()
    {
        return $this->hasMany(AdminActionLog::class, 'target_user_id')->latest('acted_at');
    }

    public function rideMatchLogs()
    {
        return $this->hasMany(RideMatchLog::class);
    }

    public function ratingsReceived()
    {
        return $this->hasMany(Rating::class, 'ratee_id')->latest();
    }

    public function ratingsGiven()
    {
        return $this->hasMany(Rating::class, 'rater_id')->latest();
    }

    public function approvedRatingsReceived()
    {
        return $this->hasMany(Rating::class, 'ratee_id')->where('moderation_status', 'approved');
    }

    public function averageRating(): float
    {
        return round((float) ($this->approvedRatingsReceived()->avg('stars') ?? 0), 2);
    }

    public function ratingCount(): int
    {
        return (int) $this->approvedRatingsReceived()->count();
    }

    /**
     * Module 1 Feature 2 Privacy Check:
     * Personal & contact info is visible ONLY to self, admin, or users sharing an ACTIVE booking (pending/confirmed).
     */
    public function canViewContactOf(User $other): bool
    {
        if ($this->id === $other->id || $this->isAdmin()) {
            return true;
        }

        // Case 1: $this is rider and $other is driver on an active booking
        $asRider = Booking::where('rider_id', $this->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereHas('ride', fn ($q) => $q->where('driver_id', $other->id))
            ->exists();

        if ($asRider) {
            return true;
        }

        // Case 2: $this is driver and $other is rider on an active booking
        return Booking::where('rider_id', $other->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereHas('ride', fn ($q) => $q->where('driver_id', $this->id))
            ->exists();
    }
}
