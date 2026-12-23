<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Rating;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\RatingFraudDetectionService;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    /**
     * Show the dedicated Rate Trip page for a completed booking.
     */
    public function create(Request $request, Booking $booking)
    {
        $user = $request->user();
        $booking->loadMissing(['ride.driver', 'ride.originPoint', 'ride.destinationPoint', 'ride.vehicle', 'rider', 'pickupPoint']);
        $ride = $booking->ride;

        $isRider = $booking->rider_id === $user->id;
        $isDriver = $ride && $ride->driver_id === $user->id;

        if (!$isRider && !$isDriver) {
            abort(403, 'You are not a participant in this booking.');
        }

        if (!$booking->isCompleted()) {
            return redirect()->route('bookings.index')->with('error', 'Ratings can only be submitted after a trip is completed.');
        }

        $ratee = $isRider ? $ride->driver : $booking->rider;
        if (!$ratee || $ratee->id === $user->id) {
            abort(403, 'Invalid rating target.');
        }

        if ($booking->ratingBy($user)) {
            return redirect()->route('bookings.index')->with('error', 'You have already submitted a rating for this completed trip.');
        }

        $ratee->loadMissing('paymentMethod');
        $rateeCompletedTripsCount = $ratee->isDriver()
            ? Booking::whereHas('ride', fn ($q) => $q->where('driver_id', $ratee->id))
                ->where('status', 'completed')
                ->count()
            : Booking::where('rider_id', $ratee->id)
                ->where('status', 'completed')
                ->count();
        $canViewPayment = $user->canViewPaymentDetailsOf($ratee);

        return view('ratings.rate', compact(
            'booking',
            'user',
            'ratee',
            'isRider',
            'isDriver',
            'rateeCompletedTripsCount',
            'canViewPayment'
        ));
    }

    /**
     * Store a 1-5 star rating & short comment for a completed booking.
     */
    public function store(Request $request, Booking $booking, RatingFraudDetectionService $fraudService)
    {
        $user = $request->user();
        $booking->loadMissing(['ride.driver', 'rider']);
        $ride = $booking->ride;

        // Only the rider or driver of this booking may rate the other party
        $isRider = $booking->rider_id === $user->id;
        $isDriver = $ride && $ride->driver_id === $user->id;

        if (!$isRider && !$isDriver) {
            abort(403, 'You are not a participant in this booking.');
        }

        // Ratings are strictly linked to completed bookings only
        if (!$booking->isCompleted()) {
            return redirect()->route('bookings.index')->with('error', 'Ratings can only be submitted after a trip is completed.');
        }

        $ratee = $isRider ? $ride->driver : $booking->rider;
        if (!$ratee || $ratee->id === $user->id) {
            abort(403, 'Invalid rating target.');
        }

        // Prevent duplicate ratings for the same booking
        if ($booking->ratingBy($user)) {
            return redirect()->route('bookings.index')->with('error', 'You have already submitted a rating for this completed trip.');
        }

        $validated = $request->validate([
            'stars' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $stars = (int) $validated['stars'];
        $comment = isset($validated['comment']) ? trim($validated['comment']) : null;
        if ($comment === '') {
            $comment = null;
        }

        $fraud = $fraudService->analyze(
            $booking,
            $user,
            $ratee,
            $stars,
            $comment,
            $request->ip()
        );

        $rating = Rating::create([
            'booking_id' => $booking->id,
            'ride_id' => $ride->id,
            'rater_id' => $user->id,
            'ratee_id' => $ratee->id,
            'rater_role' => $isRider ? 'rider' : 'driver',
            'stars' => $stars,
            'comment' => $comment,
            'is_flagged' => $fraud['is_flagged'],
            'fraud_score' => $fraud['fraud_score'],
            'fraud_reasons' => $fraud['fraud_reasons'],
            'moderation_status' => $fraud['moderation_status'],
            'ip_address' => $request->ip(),
        ]);

        if ($rating->is_flagged) {
            $admins = User::where('role', 'admin')->get();
            foreach ($admins as $admin) {
                SystemNotification::notify(
                    $admin->id,
                    'Suspicious Rating Flagged',
                    "Rating #{$rating->id} ({$stars}★ from {$user->name} to {$ratee->name}) was flagged (risk score: {$rating->fraud_score}/100).",
                    'warning'
                );
            }

            return redirect()->route('bookings.index')->with(
                'warning',
                'Your feedback was submitted and flagged for automated fraud review before appearing publicly.'
            );
        }

        SystemNotification::notify(
            $ratee->id,
            'New Trip Rating Received',
            "{$user->name} rated your completed trip {$stars}/5 stars.",
            $stars >= 4 ? 'success' : 'info'
        );

        return redirect()->route('bookings.index')->with('success', 'Thank you! Your rating and feedback have been published.');
    }

    /**
     * Public profile view showing a user's average rating and approved feedback.
     * Contact details remain protected by Module 1 Feature 2 privacy rules.
     */
    public function showProfile(Request $request, User $user)
    {
        $profileUser = $user->load('vehicle');
        $averageRating = $profileUser->averageRating();
        $ratingCount = $profileUser->ratingCount();

        $ratings = $profileUser->approvedRatingsReceived()
            ->with(['rater', 'ride.originPoint', 'ride.destinationPoint'])
            ->latest()
            ->get();

        $starDistribution = [];
        for ($s = 5; $s >= 1; $s--) {
            $starDistribution[$s] = $ratings->where('stars', $s)->count();
        }

        $completedTripsCount = $profileUser->isDriver()
            ? Booking::whereHas('ride', fn ($q) => $q->where('driver_id', $profileUser->id))
                ->where('status', 'completed')
                ->count()
            : Booking::where('rider_id', $profileUser->id)
                ->where('status', 'completed')
                ->count();

        $canViewContact = $request->user()->canViewContactOf($profileUser);

        return view('ratings.profile', compact(
            'profileUser',
            'averageRating',
            'ratingCount',
            'ratings',
            'starDistribution',
            'completedTripsCount',
            'canViewContact'
        ));
    }

    /**
     * Admin: Approve a flagged rating so it counts toward the user's average rating.
     */
    public function approve(Request $request, Rating $rating)
    {
        $rating->update([
            'moderation_status' => 'approved',
            'is_flagged' => false,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        SystemNotification::notify(
            $rating->ratee_id,
            'New Trip Rating Received',
            "A {$rating->stars}/5 star rating for your completed trip has been approved.",
            $rating->stars >= 4 ? 'success' : 'info'
        );

        return back()->with('success', "Flagged rating #{$rating->id} approved and published.");
    }

    /**
     * Admin: Reject a fraudulent/spam rating so it stays excluded from the user's average.
     */
    public function reject(Request $request, Rating $rating)
    {
        $rating->update([
            'moderation_status' => 'rejected',
            'is_flagged' => true,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Suspicious rating #{$rating->id} rejected and excluded from profile average.");
    }
}
