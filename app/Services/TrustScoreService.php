<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Ride;
use App\Models\TrustScoreLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TrustScoreService
{
    public function recalculateForUser(User $user, string $reason = 'activity_update'): User
    {
        $metrics = $this->collectMetrics($user);
        $evaluation = $this->evaluate($user, $metrics);

        $hasChanged = $user->trust_evaluated_at === null
            || (float) $user->trust_score !== $evaluation['score']
            || $user->trust_tier !== $evaluation['tier']
            || (bool) $user->is_verified_trusted !== $evaluation['is_verified_trusted']
            || (int) $user->completed_trips_count !== $metrics['completed_trips']
            || (int) $user->cancelled_trips_count !== $metrics['cancelled_trips']
            || (int) $user->complaints_count !== $metrics['complaints_count'];

        $user->update([
            'trust_score' => $evaluation['score'],
            'trust_tier' => $evaluation['tier'],
            'is_verified_trusted' => $evaluation['is_verified_trusted'],
            'completed_trips_count' => $metrics['completed_trips'],
            'cancelled_trips_count' => $metrics['cancelled_trips'],
            'cancellation_rate' => $metrics['cancellation_rate'],
            'average_rating' => $metrics['average_rating'],
            'ratings_count' => $metrics['ratings_count'],
            'complaints_count' => $metrics['complaints_count'],
            'trust_warning_message' => $evaluation['warning_message'],
            'trust_restricted_at' => $evaluation['restricted_at'],
            'trust_evaluated_at' => now(),
        ]);

        if ($hasChanged || $reason === 'manual_refresh') {
            TrustScoreLog::create([
                'user_id' => $user->id,
                'score' => $evaluation['score'],
                'tier' => $evaluation['tier'],
                'is_verified_trusted' => $evaluation['is_verified_trusted'],
                'completed_trips' => $metrics['completed_trips'],
                'cancellation_rate' => $metrics['cancellation_rate'],
                'average_rating' => $metrics['average_rating'],
                'complaints_count' => $metrics['complaints_count'],
                'reason' => $reason,
                'warning_message' => $evaluation['warning_message'],
            ]);
        }

        return $user->fresh();
    }

    /**
     * Public integration hook for M3-2 (Rating & Feedback System).
     */
    public function syncExternalRating(User $user, ?float $averageRating, int $ratingsCount, string $reason = 'rating_updated'): User
    {
        $user->update([
            'average_rating' => $ratingsCount > 0 && $averageRating !== null
                ? round(min(5.0, max(1.0, $averageRating)), 2)
                : null,
            'ratings_count' => max(0, $ratingsCount),
        ]);

        return $this->recalculateForUser($user->fresh(), $reason);
    }

    /**
     * Public integration hook for M3-5 (Complaint & Admin Action Management).
     */
    public function syncExternalComplaints(User $user, int $complaintsCount, string $reason = 'complaint_updated'): User
    {
        $user->update([
            'complaints_count' => max(0, $complaintsCount),
        ]);

        return $this->recalculateForUser($user->fresh(), $reason);
    }

    public function breakdownForUser(User $user): array
    {
        $metrics = $this->collectMetrics($user);

        return $this->evaluate($user, $metrics);
    }

    private function collectMetrics(User $user): array
    {
        if ($user->isDriver()) {
            $completedTrips = Ride::where('driver_id', $user->id)->where('status', 'completed')->count();
            $cancelledTrips = Ride::where('driver_id', $user->id)->where('status', 'cancelled')->count();
        } else {
            $completedTrips = Booking::where('rider_id', $user->id)->where('status', 'completed')->count();
            $cancelledTrips = Booking::where('rider_id', $user->id)->where('status', 'cancelled')->count();
        }

        $decidedTrips = $completedTrips + $cancelledTrips;
        $cancellationRate = $decidedTrips > 0 ? round(($cancelledTrips / $decidedTrips) * 100, 2) : 0.0;

        [$averageRating, $ratingsCount] = $this->resolveRatingMetrics($user);
        $complaintsCount = $this->resolveComplaintsCount($user);

        return [
            'completed_trips' => $completedTrips,
            'cancelled_trips' => $cancelledTrips,
            'decided_trips' => $decidedTrips,
            'cancellation_rate' => $cancellationRate,
            'average_rating' => $averageRating,
            'ratings_count' => $ratingsCount,
            'complaints_count' => $complaintsCount,
        ];
    }

    private function resolveRatingMetrics(User $user): array
    {
        // Ready for M3-2: auto-read from `ratings` table (`stars` / `rating` / `score`).
        if (Schema::hasTable('ratings')) {
            $targetColumn = Schema::hasColumn('ratings', 'ratee_id')
                ? 'ratee_id'
                : (Schema::hasColumn('ratings', 'rated_user_id') ? 'rated_user_id' : null);
            $scoreColumn = Schema::hasColumn('ratings', 'stars')
                ? 'stars'
                : (Schema::hasColumn('ratings', 'rating')
                    ? 'rating'
                    : (Schema::hasColumn('ratings', 'score') ? 'score' : null));

            if ($targetColumn && $scoreColumn) {
                $query = DB::table('ratings')->where($targetColumn, $user->id);
                if (Schema::hasColumn('ratings', 'moderation_status')) {
                    $query->where('moderation_status', 'approved');
                }

                $aggregate = $query
                    ->selectRaw("COUNT(*) as total_count, AVG({$scoreColumn}) as avg_score")
                    ->first();

                $count = (int) ($aggregate->total_count ?? 0);
                if ($count > 0) {
                    return [round((float) $aggregate->avg_score, 2), $count];
                }
            }
        }

        $count = (int) ($user->ratings_count ?? 0);
        $average = $count > 0 && $user->average_rating !== null ? round((float) $user->average_rating, 2) : null;

        return [$average, $count];
    }

    private function resolveComplaintsCount(User $user): int
    {
        // Ready for M3-5: auto-read from `complaints` table (excluding dismissed complaints).
        if (Schema::hasTable('complaints')) {
            $targetColumn = Schema::hasColumn('complaints', 'reported_user_id')
                ? 'reported_user_id'
                : (Schema::hasColumn('complaints', 'accused_id') ? 'accused_id' : null);

            if ($targetColumn) {
                $baseQuery = DB::table('complaints')->where($targetColumn, $user->id);

                if ((clone $baseQuery)->exists()) {
                    $activeQuery = clone $baseQuery;
                    if (Schema::hasColumn('complaints', 'status')) {
                        $activeQuery->where('status', '!=', 'dismissed');
                    }

                    return (int) $activeQuery->count();
                }
            }
        }

        return max(0, (int) ($user->complaints_count ?? 0));
    }

    private function evaluate(User $user, array $metrics): array
    {
        $neutralRating = (float) config('trust.default_neutral_rating', 4.0);
        $usingDefaultRating = $metrics['ratings_count'] === 0 || $metrics['average_rating'] === null;
        $effectiveRating = $usingDefaultRating ? $neutralRating : min(5.0, max(1.0, (float) $metrics['average_rating']));

        $ratingMax = (float) config('trust.weights.rating_max', 40.0);
        $ratingPoints = round(($effectiveRating / 5.0) * $ratingMax, 2);

        $tripBase = (float) config('trust.weights.completed_trips_base', 15.0);
        $tripBonusPerTrip = (float) config('trust.weights.completed_trips_bonus_per_trip', 3.0);
        $tripBonusCap = (float) config('trust.weights.completed_trips_bonus_cap', 15.0);
        $tripPoints = round($tripBase + min($tripBonusCap, $metrics['completed_trips'] * $tripBonusPerTrip), 2);

        $cancellationMax = (float) config('trust.weights.cancellation_max', 30.0);
        $cancellationRatio = $metrics['decided_trips'] > 0
            ? ($metrics['cancelled_trips'] / $metrics['decided_trips'])
            : 0.0;
        $reliabilityPoints = round($cancellationMax * (1.0 - $cancellationRatio), 2);

        $complaintPenalty = round(min(
            (float) config('trust.weights.complaint_penalty_max', 60.0),
            $metrics['complaints_count'] * (float) config('trust.weights.complaint_penalty', 12.0)
        ), 2);

        $score = round(max(0.0, min(100.0, $ratingPoints + $tripPoints + $reliabilityPoints - $complaintPenalty)), 2);

        $isVerifiedTrusted = $user->isApprovedDriver()
            && $score >= (float) config('trust.thresholds.verified_badge_min_score', 80.0)
            && $metrics['completed_trips'] >= (int) config('trust.thresholds.verified_badge_min_completed_trips', 2)
            && $metrics['complaints_count'] <= (int) config('trust.thresholds.verified_badge_max_complaints', 0);

        $restrictionBelow = (float) config('trust.thresholds.restriction_below_score', 40.0);
        $warningBelow = (float) config('trust.thresholds.warning_below_score', 60.0);

        if ($score < $restrictionBelow) {
            $tier = 'restricted';
            $restrictedAt = $user->trust_restricted_at ?? now();
            $warningMessage = "Account restricted: your trust score ({$score}/100) fell below {$restrictionBelow}. Booking requests and new ride postings are paused.";
        } elseif ($score < $warningBelow) {
            $tier = 'warned';
            $restrictedAt = null;
            $warningMessage = "Low trust score warning ({$score}/100): reduce cancellations and avoid complaints to prevent account restriction below {$restrictionBelow}.";
        } elseif ($isVerifiedTrusted) {
            $tier = 'verified';
            $restrictedAt = null;
            $warningMessage = null;
        } else {
            $tier = 'good';
            $restrictedAt = null;
            $warningMessage = null;
        }

        return [
            'score' => $score,
            'tier' => $tier,
            'is_verified_trusted' => $isVerifiedTrusted,
            'warning_message' => $warningMessage,
            'restricted_at' => $restrictedAt,
            'rating_points' => $ratingPoints,
            'trip_points' => $tripPoints,
            'reliability_points' => $reliabilityPoints,
            'complaint_penalty' => $complaintPenalty,
            'using_default_rating' => $usingDefaultRating,
            'effective_rating' => $effectiveRating,
            'metrics' => $metrics,
        ];
    }
}
