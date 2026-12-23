<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\LoyaltyTransaction;
use App\Models\Ride;
use App\Models\User;

class LoyaltyService
{
    public function isEligible(User $user): bool
    {
        return $user->isLoyalClient();
    }

    public function applyBookingBenefit(User $user, Ride $ride, Booking $booking, string $requestedBenefit = 'auto'): void
    {
        $booking->refresh();
        $baseFare = round((float) $booking->calculated_fare_share, 2);

        if ($requestedBenefit === 'cashback_redeem' && (float) $user->loyalty_cashback_balance > 0 && $baseFare > 0) {
            $redeemAmount = round(min((float) $user->loyalty_cashback_balance, $baseFare), 2);
            if ($redeemAmount > 0) {
                $user->decrement('loyalty_cashback_balance', $redeemAmount);
                $booking->update([
                    'loyalty_benefit_type' => 'cashback_redeem',
                    'loyalty_discount_amount' => $redeemAmount,
                ]);
                LoyaltyTransaction::create([
                    'user_id' => $user->id,
                    'booking_id' => $booking->id,
                    'ride_id' => $ride->id,
                    'type' => 'cashback_redeemed',
                    'amount' => $redeemAmount,
                    'base_fare' => $baseFare,
                    'description' => "Redeemed ৳{$redeemAmount} cashback credit on Booking #{$booking->id}.",
                ]);
            }

            return;
        }

        if (!$this->isEligible($user) || $requestedBenefit === 'none') {
            return;
        }

        $mode = in_array($requestedBenefit, ['discount', 'cashback'], true)
            ? $requestedBenefit
            : ($user->loyalty_preference === 'discount' ? 'discount' : 'cashback');

        if ($mode === 'discount' && $baseFare > 0) {
            $rate = (float) config('trust.loyalty.discount_rate', 0.10);
            $discount = round($baseFare * $rate, 2);
            $booking->update([
                'loyalty_benefit_type' => 'discount',
                'loyalty_discount_amount' => $discount,
            ]);
            LoyaltyTransaction::create([
                'user_id' => $user->id,
                'booking_id' => $booking->id,
                'ride_id' => $ride->id,
                'type' => 'discount_applied',
                'amount' => $discount,
                'base_fare' => $baseFare,
                'description' => "Applied " . ($rate * 100) . "% loyal client discount on Booking #{$booking->id}.",
            ]);

            return;
        }

        if ($mode === 'cashback') {
            $booking->update([
                'loyalty_benefit_type' => 'cashback',
                'loyalty_discount_amount' => 0.00,
            ]);
        }
    }

    public function syncDiscountsOnRide(Ride $ride): void
    {
        $rate = (float) config('trust.loyalty.discount_rate', 0.10);
        $ride->bookings()
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('loyalty_benefit_type', 'discount')
            ->get()
            ->each(function (Booking $booking) use ($rate): void {
                $baseFare = round((float) $booking->calculated_fare_share, 2);
                $newDiscount = round($baseFare * $rate, 2);
                $booking->update(['loyalty_discount_amount' => $newDiscount]);

                LoyaltyTransaction::where('booking_id', $booking->id)
                    ->where('type', 'discount_applied')
                    ->update([
                        'amount' => $newDiscount,
                        'base_fare' => $baseFare,
                    ]);
            });
    }

    public function awardCompletionCashback(Booking $booking): float
    {
        $booking->refresh();
        if ($booking->status !== 'completed' || (float) $booking->cashback_awarded > 0) {
            return 0.0;
        }

        $rider = $booking->rider()->first();
        if (!$rider || !$this->isEligible($rider)) {
            return 0.0;
        }

        if ($booking->loyalty_benefit_type !== 'cashback') {
            return 0.0;
        }

        $alreadyAwarded = LoyaltyTransaction::where('booking_id', $booking->id)
            ->where('type', 'cashback_earned')
            ->exists();
        if ($alreadyAwarded) {
            return 0.0;
        }

        $rate = (float) config('trust.loyalty.cashback_rate', 0.10);
        $netFare = $booking->netFareShare();
        $cashback = round($netFare * $rate, 2);
        if ($cashback <= 0) {
            return 0.0;
        }

        $rider->increment('loyalty_cashback_balance', $cashback);
        $booking->update(['cashback_awarded' => $cashback]);

        LoyaltyTransaction::create([
            'user_id' => $rider->id,
            'booking_id' => $booking->id,
            'ride_id' => $booking->ride_id,
            'type' => 'cashback_earned',
            'amount' => $cashback,
            'base_fare' => $netFare,
            'description' => "Earned " . ($rate * 100) . "% loyal client cashback on completed Ride #{$booking->ride_id}.",
        ]);

        return $cashback;
    }

    public function refundRedeemedCashback(Booking $booking): void
    {
        $booking->refresh();
        if ($booking->loyalty_benefit_type !== 'cashback_redeem' || (float) $booking->loyalty_discount_amount <= 0) {
            return;
        }

        $alreadyRefunded = LoyaltyTransaction::where('booking_id', $booking->id)
            ->where('type', 'cashback_refunded')
            ->exists();
        if ($alreadyRefunded) {
            return;
        }

        $refundAmount = round((float) $booking->loyalty_discount_amount, 2);
        $rider = $booking->rider()->first();
        if ($rider) {
            $rider->increment('loyalty_cashback_balance', $refundAmount);
            LoyaltyTransaction::create([
                'user_id' => $rider->id,
                'booking_id' => $booking->id,
                'ride_id' => $booking->ride_id,
                'type' => 'cashback_refunded',
                'amount' => $refundAmount,
                'base_fare' => (float) $booking->calculated_fare_share,
                'description' => "Refunded ৳{$refundAmount} redeemed cashback after Booking #{$booking->id} became {$booking->status}.",
            ]);
        }

        $booking->update(['loyalty_discount_amount' => 0.00]);
    }
}
