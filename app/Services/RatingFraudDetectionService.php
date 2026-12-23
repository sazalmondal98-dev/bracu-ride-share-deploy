<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Rating;
use App\Models\User;

class RatingFraudDetectionService
{
    public const FLAG_THRESHOLD = 50;

    /**
     * Evaluate a submitted rating for potential fraud, spam, or collusion.
     *
     * @return array{fraud_score: int, fraud_reasons: array<int, string>, is_flagged: bool, moderation_status: string}
     */
    public function analyze(
        Booking $booking,
        User $rater,
        User $ratee,
        int $stars,
        ?string $comment,
        ?string $ipAddress = null
    ): array {
        $score = 0;
        $reasons = [];

        // 1. High submission velocity from rater (burst spam)
        $recentRaterCount = Rating::where('rater_id', $rater->id)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->count();
        if ($recentRaterCount >= 5) {
            $score += 50;
            $reasons[] = 'High submission velocity: 5+ ratings submitted within 10 minutes.';
        }

        // 2. Target account flood (many ratings received in short window)
        $recentRateeCount = Rating::where('ratee_id', $ratee->id)
            ->where('created_at', '>=', now()->subMinutes(15))
            ->count();
        if ($recentRateeCount >= 5) {
            $score += 45;
            $reasons[] = 'Target user received 5+ ratings within 15 minutes.';
        }

        // 3. Shared IP / sockpuppet detection
        if (!empty($ipAddress)) {
            $sharedIpWithRatee = Rating::where('ip_address', $ipAddress)
                ->where('created_at', '>=', now()->subDay())
                ->where(function ($q) use ($rater, $ratee) {
                    $q->where('rater_id', $ratee->id)
                        ->orWhere(function ($sub) use ($rater, $ratee) {
                            $sub->where('ratee_id', $ratee->id)
                                ->where('rater_id', '!=', $rater->id);
                        });
                })
                ->exists();

            if ($sharedIpWithRatee) {
                $score += 35;
                $reasons[] = 'Shared IP address detected with target user or another rater on the same target.';
            }
        }

        // 4. Reciprocal 5-star farming / collusion ring
        if ($stars === 5) {
            $pairFiveStars = Rating::where('stars', 5)
                ->where('created_at', '>=', now()->subDays(7))
                ->where(function ($q) use ($rater, $ratee) {
                    $q->where(fn ($a) => $a->where('rater_id', $rater->id)->where('ratee_id', $ratee->id))
                        ->orWhere(fn ($b) => $b->where('rater_id', $ratee->id)->where('ratee_id', $rater->id));
                })
                ->count();

            if ($pairFiveStars >= 4) {
                $score += 50;
                $reasons[] = 'Potential rating farming: repeated 5-star exchanges between the same two users.';
            }
        }

        // 5. Sudden 1-star review bombing on an established high-rated user
        if ($stars === 1) {
            $approvedCount = $ratee->approvedRatingsReceived()->count();
            $approvedAvg = $ratee->averageRating();
            $recentOneStars = Rating::where('ratee_id', $ratee->id)
                ->where('stars', 1)
                ->where('created_at', '>=', now()->subDay())
                ->count();

            if ($approvedCount >= 3 && $approvedAvg >= 4.0 && $recentOneStars >= 2) {
                $score += 50;
                $reasons[] = 'Potential review bombing: cluster of 1-star ratings on a high-rated user.';
            }
        }

        // 6. Comment content analysis (URLs, repetitive spam, copy-paste duplicates)
        $trimmedComment = trim((string) $comment);
        if ($trimmedComment !== '') {
            if (preg_match('/(https?:\/\/|www\.|\b[a-z0-9-]+\.(com|net|org|xyz|io|ly)\b)/i', $trimmedComment)) {
                $score += 55;
                $reasons[] = 'Comment contains an external URL or promotional link.';
            }

            if (preg_match('/(.)\1{5,}/u', $trimmedComment)) {
                $score += 35;
                $reasons[] = 'Comment contains repetitive character spam.';
            }

            if (mb_strlen($trimmedComment) >= 5) {
                $duplicateCount = Rating::where('rater_id', $rater->id)
                    ->whereRaw('LOWER(TRIM(comment)) = ?', [mb_strtolower($trimmedComment)])
                    ->count();

                if ($duplicateCount >= 2) {
                    $score += 40;
                    $reasons[] = 'Duplicate copy-paste comment detected across multiple ratings.';
                }
            }
        }

        // 7. Rapid booking-to-rating anomaly (< 2 minutes)
        if ($booking->created_at && $booking->created_at->diffInSeconds(now()) < 120) {
            $score += 30;
            $reasons[] = 'Booking was created, completed, and rated within 2 minutes.';
        }

        $score = min(100, $score);
        $isFlagged = $score >= self::FLAG_THRESHOLD;

        return [
            'fraud_score' => $score,
            'fraud_reasons' => $reasons,
            'is_flagged' => $isFlagged,
            'moderation_status' => $isFlagged ? 'flagged' : 'approved',
        ];
    }
}
