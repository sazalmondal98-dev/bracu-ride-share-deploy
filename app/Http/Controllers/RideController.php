<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\RideSchedule;
use App\Models\RideStop;
use App\Models\RouteDistance;
use App\Services\CarpoolSquadService;
use App\Services\FareCalculatorService;
use App\Services\FareLedgerService;
use App\Services\LoyaltyService;
use App\Services\NotificationService;
use App\Services\SqliteImmediateTransaction;
use App\Services\TrustScoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RideController extends Controller
{
    public function index(Request $request, CarpoolSquadService $squadService)
    {
        $user = $request->user();
        $pickupPoints = PickupPoint::orderBy('is_campus_gate')->orderBy('area')->get();
        $trustedPeerIds = $squadService->getTrustedPeerUserIds($user);

        $rides = Ride::with(['driver', 'vehicle', 'originPoint', 'destinationPoint', 'stops.pickupPoint'])
            ->where('departure_time', '>', now())
            ->where('status', 'open')
            ->where('available_seats', '>', 0)
            ->when($request->filled('origin_point_id'), fn ($q) => $q->where('origin_point_id', $request->origin_point_id))
            ->when($request->filled('destination_point_id'), fn ($q) => $q->where('destination_point_id', $request->destination_point_id))
            ->when($user->same_gender_only, fn ($q) => $q->whereHas('driver', fn ($dq) => $dq->where('gender', $user->gender)))
            ->orderBy('departure_time')
            ->get()
            ->filter(function ($ride) use ($user) {
                // Respect driver's same-gender-only preference too
                if ($ride->same_gender_only && $ride->driver->gender !== $user->gender && $ride->driver_id !== $user->id) {
                    return false;
                }

                return true;
            })
            ->sort(function (Ride $a, Ride $b) use ($trustedPeerIds): int {
                $peerCmp = (in_array($b->driver_id, $trustedPeerIds, true) ? 1 : 0) <=> (in_array($a->driver_id, $trustedPeerIds, true) ? 1 : 0);
                if ($peerCmp !== 0) {
                    return $peerCmp;
                }

                $verifiedCmp = ((int) $b->driver->is_verified_trusted) <=> ((int) $a->driver->is_verified_trusted);
                if ($verifiedCmp !== 0) {
                    return $verifiedCmp;
                }

                $scoreCmp = ((float) $b->driver->trust_score) <=> ((float) $a->driver->trust_score);
                if ($scoreCmp !== 0) {
                    return $scoreCmp;
                }

                return $a->departure_time->timestamp <=> $b->departure_time->timestamp;
            })
            ->values();

        return view('rides.index', compact('rides', 'pickupPoints', 'user', 'trustedPeerIds'));
    }

    public function create(Request $request)
    {
        $user = $request->user()->load('vehicle');
        if ($user->isTrustRestricted()) {
            return redirect()->route('trust.index')->with('error', $user->trust_warning_message ?: 'Your account is restricted from posting rides due to a low trust score.');
        }
        if (!$user->vehicle) {
            return redirect()->route('profile.edit')->with('error', 'Please configure your vehicle details before posting a ride.');
        }

        $pickupPoints = PickupPoint::with('areaRecord')->orderBy('is_campus_gate')->orderBy('area')->get();
        $distanceMatrix = RouteDistance::all()->map(fn ($r) => [
            'from_id' => $r->from_point_id,
            'to_id' => $r->to_point_id,
            'distance_km' => (float) $r->distance_km,
            'default_toll_bdt' => (float) $r->default_toll_bdt,
        ])->values();

        return view('rides.create', compact('user', 'pickupPoints', 'distanceMatrix'));
    }

    public function store(Request $request, FareCalculatorService $fareCalculator)
    {
        $user = $request->user()->load('vehicle');
        if ($user->isTrustRestricted()) {
            return redirect()->route('trust.index')->with('error', $user->trust_warning_message ?: 'Your account is restricted from posting rides due to a low trust score.');
        }
        $vehicle = $user->vehicle;

        if (!$vehicle) {
            return redirect()->route('profile.edit')->with('error', 'Please add your vehicle first.');
        }

        $validated = $request->validate([
            'origin_point_id' => ['required', 'exists:pickup_points,id', 'different:destination_point_id'],
            'destination_point_id' => ['required', 'exists:pickup_points,id'],
            'stop_point_ids' => ['nullable', 'array', 'max:10'],
            'stop_point_ids.*' => ['nullable', 'integer', 'exists:pickup_points,id'],
            'schedule_mode' => ['required', 'in:one_time,recurring'],
            'departure_time' => ['required_if:schedule_mode,one_time', 'nullable', 'date', 'after:now'],
            'schedule_start_date' => ['required_if:schedule_mode,recurring', 'nullable', 'date', 'after_or_equal:today'],
            'schedule_end_date' => ['required_if:schedule_mode,recurring', 'nullable', 'date', 'after_or_equal:schedule_start_date'],
            'recurring_departure_time' => ['required_if:schedule_mode,recurring', 'nullable', 'date_format:H:i'],
            'weekdays' => ['required_if:schedule_mode,recurring', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:0,4'],
            'fare_method' => ['required', 'in:equal_split,driver_price'],
            'price_per_seat' => ['required_if:fare_method,driver_price', 'nullable', 'numeric', 'gt:0', 'max:100000'],
            'toll_cost' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'same_gender_only' => ['nullable', 'boolean'],
        ]);

        $destination = PickupPoint::findOrFail($validated['destination_point_id']);
        if (!$destination->is_campus_gate) {
            return back()->withInput()->withErrors(['destination_point_id' => 'The destination must be an approved campus gate.']);
        }

        $stopPointIds = array_values(array_filter(array_map('intval', $validated['stop_point_ids'] ?? []), fn ($id) => $id > 0));
        $validated['same_gender_only'] = $request->boolean('same_gender_only', $user->same_gender_only);
        if (count(array_unique($stopPointIds)) !== count($stopPointIds)) {
            return back()->withInput()->withErrors(['stop_point_ids' => 'A pickup point can appear only once in the ordered stops.']);
        }
        if (in_array((int) $validated['origin_point_id'], $stopPointIds, true) || in_array((int) $validated['destination_point_id'], $stopPointIds, true)) {
            return back()->withInput()->withErrors(['stop_point_ids' => 'Stops must be unique pickup points between the origin and campus gate.']);
        }
        if (!empty($stopPointIds) && PickupPoint::whereIn('id', $stopPointIds)->where('is_campus_gate', true)->exists()) {
            return back()->withInput()->withErrors(['stop_point_ids' => 'Campus gates cannot be intermediate pickup stops.']);
        }

        if ($validated['schedule_mode'] === 'recurring') {
            $start = Carbon::parse($validated['schedule_start_date']);
            $end = Carbon::parse($validated['schedule_end_date']);
            if ($start->diffInDays($end) > 90) {
                return back()->withInput()->withErrors(['schedule_end_date' => 'A recurring schedule can span at most 90 days.']);
            }
        }

        $route = RouteDistance::findBetween((int) $validated['origin_point_id'], (int) $validated['destination_point_id']);
        if (!$route) {
            return back()->withInput()->with('error', 'No predefined distance exists between the selected pickup and drop-off points.');
        }

        $toll = isset($validated['toll_cost']) ? (float) $validated['toll_cost'] : (float) $route->default_toll_bdt;
        $rideCount = DB::transaction(function () use ($user, $vehicle, $fareCalculator, $route, $validated, $stopPointIds, $toll): int {
            if ($validated['schedule_mode'] !== 'recurring') {
                $this->createRideInstance($user, $vehicle, $fareCalculator, $route, $validated, $stopPointIds, $toll, $validated['departure_time']);

                return 1;
            }

            $schedule = RideSchedule::create([
                'driver_id' => $user->id,
                'start_date' => $validated['schedule_start_date'],
                'end_date' => $validated['schedule_end_date'],
                'departure_time' => $validated['recurring_departure_time'],
                'weekdays' => array_values(array_unique(array_map('intval', $validated['weekdays']))),
                'is_active' => true,
            ]);
            $start = Carbon::parse($schedule->start_date)->startOfDay();
            $end = Carbon::parse($schedule->end_date)->startOfDay();
            $created = 0;
            for ($date = $start; $date->lte($end); $date->addDay()) {
                if (!in_array($date->dayOfWeek, $schedule->weekdays, true)) {
                    continue;
                }

                $departureTime = $date->format('Y-m-d') . ' ' . $schedule->departure_time;
                $this->createRideInstance($user, $vehicle, $fareCalculator, $route, $validated, $stopPointIds, $toll, $departureTime, $schedule->id, $date->toDateString());
                $created++;
            }

            return $created;
        });

        return redirect()->route('driver.dashboard')->with('success', "Published {$rideCount} ride instance(s) with {$validated['fare_method']} fare calculation.");
    }

    public function edit(Request $request, Ride $ride)
    {
        $user = $request->user()->load('vehicle');
        if ($ride->driver_id !== $user->id) {
            abort(403, 'You can only edit your own rides.');
        }

        if (!in_array($ride->status, ['open', 'full'], true)) {
            return redirect()->route('driver.dashboard')->with('error', 'Only active upcoming rides can be edited.');
        }

        $pickupPoints = PickupPoint::orderBy('is_campus_gate')->orderBy('area')->get();
        $distanceMatrix = RouteDistance::all()->map(fn ($r) => [
            'from_id' => $r->from_point_id,
            'to_id' => $r->to_point_id,
            'distance_km' => (float) $r->distance_km,
            'default_toll_bdt' => (float) $r->default_toll_bdt,
        ])->values();

        return view('rides.edit', compact('user', 'ride', 'pickupPoints', 'distanceMatrix'));
    }

    public function update(
        Request $request,
        Ride $ride,
        FareCalculatorService $fareCalculator,
        NotificationService $notificationService,
        LoyaltyService $loyaltyService
    ) {
        abort_unless($ride->driver_id === $request->user()->id, 403, 'You can only edit your own rides.');
        abort_unless(in_array($ride->status, ['open', 'full'], true) && $ride->departure_time->isFuture(), 409, 'Only upcoming active rides can be edited.');

        $isFullRouteEdit = $request->filled('origin_point_id') && $request->filled('destination_point_id');

        $validated = $request->validate([
            'origin_point_id' => $isFullRouteEdit ? ['required', 'exists:pickup_points,id', 'different:destination_point_id'] : ['nullable'],
            'destination_point_id' => $isFullRouteEdit ? ['required', 'exists:pickup_points,id'] : ['nullable'],
            'departure_time' => ['required', 'date', 'after:now'],
            'toll_cost' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'fare_method' => $isFullRouteEdit ? ['nullable', 'in:equal_split,driver_price'] : ['required', 'in:equal_split,driver_price'],
            'price_per_seat' => ['required_if:fare_method,driver_price', 'nullable', 'numeric', 'gt:0', 'max:100000'],
            'stop_point_ids' => ['nullable', 'array', 'max:10'],
            'stop_point_ids.*' => ['nullable', 'integer', 'exists:pickup_points,id'],
            'same_gender_only' => ['nullable', 'boolean'],
            'change_note' => ['nullable', 'string', 'max:255'],
        ]);

        $originId = $isFullRouteEdit ? (int) $validated['origin_point_id'] : (int) $ride->origin_point_id;
        $destinationId = $isFullRouteEdit ? (int) $validated['destination_point_id'] : (int) $ride->destination_point_id;

        $route = null;
        $distanceKm = (float) $ride->distance_km;
        $toll = isset($validated['toll_cost']) ? (float) $validated['toll_cost'] : (float) $ride->toll_cost;

        if ($isFullRouteEdit) {
            $route = RouteDistance::findBetween($originId, $destinationId);
            if (!$route) {
                return back()->withInput()->with('error', 'No predefined distance exists between the selected pickup and drop-off points.');
            }
            $distanceKm = (float) $route->distance_km;
            if (!isset($validated['toll_cost'])) {
                $toll = (float) $route->default_toll_bdt;
            }
        }

        $hasStopInput = $request->input('stop_point_ids') !== null;
        $oldStopIds = $ride->stops()->pluck('pickup_point_id')->map(fn ($id) => (int) $id)->all();
        $stopPointIds = $hasStopInput
            ? array_values(array_filter(array_map('intval', $validated['stop_point_ids'] ?? []), fn ($id) => $id > 0))
            : array_values(array_filter($oldStopIds, fn ($id) => $id !== $originId));

        if (count(array_unique($stopPointIds)) !== count($stopPointIds)
            || in_array($originId, $stopPointIds, true)
            || in_array($destinationId, $stopPointIds, true)
            || (!empty($stopPointIds) && PickupPoint::whereIn('id', $stopPointIds)->where('is_campus_gate', true)->exists())) {
            return back()->withInput()->withErrors(['stop_point_ids' => 'Pickup stops must be approved non-campus points before the destination.']);
        }

        $requiredStops = $ride->bookings()->whereIn('status', ['pending', 'confirmed'])->pluck('pickup_point_id')->map(fn ($id) => (int) $id)->all();
        $allowedStops = $hasStopInput ? array_merge([$originId], $stopPointIds) : ($oldStopIds ?: [$originId]);
        if (!$isFullRouteEdit && array_diff($requiredStops, $allowedStops)) {
            return back()->withInput()->withErrors(['stop_point_ids' => 'Keep every pickup point already selected by an active rider.']);
        }

        $fareMethod = $validated['fare_method'] ?? $ride->fare_method ?? 'equal_split';
        $pricePerSeat = $fareMethod === 'driver_price'
            ? ($validated['price_per_seat'] ?? $ride->getRawOriginal('price_per_seat'))
            : null;

        $changed = [];
        if (!$ride->departure_time->equalTo(Carbon::parse($validated['departure_time']))) {
            $changed[] = 'departure time';
        }
        if ((int) $ride->origin_point_id !== $originId || (int) $ride->destination_point_id !== $destinationId) {
            $changed[] = 'route points';
        }
        if ((float) $ride->toll_cost !== $toll) {
            $changed[] = 'toll cost';
        }
        if ($ride->fare_method !== $fareMethod || (float) $ride->getRawOriginal('price_per_seat') !== (float) ($pricePerSeat ?? 0)) {
            $changed[] = 'fare method or price';
        }
        $newOrderedStops = array_merge([$originId], $stopPointIds);
        if ($hasStopInput && $oldStopIds !== $newOrderedStops) {
            $changed[] = 'pickup stop order';
        }
        if (!empty($validated['change_note'])) {
            $changed[] = $validated['change_note'];
        }

        $vehicle = $request->user()->load('vehicle')->vehicle;
        $efficiency = (float) ($vehicle?->fuel_efficiency_km_per_unit ?? $ride->fuel_efficiency_snapshot);
        $fuelPrice = (float) ($vehicle?->fuel_price_per_unit ?? $ride->fuel_price_snapshot);

        DB::transaction(function () use (
            $request,
            $ride,
            $fareCalculator,
            $loyaltyService,
            $validated,
            $isFullRouteEdit,
            $originId,
            $destinationId,
            $distanceKm,
            $efficiency,
            $fuelPrice,
            $toll,
            $fareMethod,
            $pricePerSeat,
            $hasStopInput,
            $newOrderedStops
        ): void {
            $ride->origin_point_id = $originId;
            $ride->destination_point_id = $destinationId;
            $ride->departure_time = $validated['departure_time'];
            if ($isFullRouteEdit) {
                $ride->same_gender_only = $request->boolean('same_gender_only');
            }
            $ride->distance_km = $distanceKm;
            $ride->fuel_efficiency_snapshot = $efficiency;
            $ride->fuel_price_snapshot = $fuelPrice;
            $ride->toll_cost = $toll;
            $ride->fare_method = $fareMethod;
            $ride->price_per_seat = $pricePerSeat;

            $calculated = $fareCalculator->calculate($distanceKm, $efficiency, $fuelPrice, $toll, 1);
            $ride->estimated_fuel_cost = $calculated['fuel_cost_bdt'];
            $ride->total_non_profit_cost = $calculated['total_non_profit_cost_bdt'];
            $ride->save();

            if ($hasStopInput) {
                $ride->stops()->delete();
                foreach ($newOrderedStops as $index => $pickupPointId) {
                    RideStop::create(['ride_id' => $ride->id, 'pickup_point_id' => $pickupPointId, 'stop_order' => $index + 1]);
                }
            }

            $fareCalculator->recalculateRideBookingShares($ride->fresh());
            $loyaltyService->syncDiscountsOnRide($ride->fresh());
        });

        $changeSummary = !empty($changed) ? implode(', ', $changed) : 'ride details were updated';
        $notifiedCount = $notificationService->notifyRideChanged($ride->fresh(), $changeSummary);

        $redirect = $isFullRouteEdit ? redirect()->route('driver.dashboard') : back();

        return $redirect->with('success', $changed
            ? "Ride details updated. {$notifiedCount} rider(s) notified."
            : 'Ride details saved.');
    }

    public function confirm(Request $request, Ride $ride)
    {
        abort_unless($ride->driver_id === $request->user()->id, 403, 'You can only confirm your own rides.');

        if (!in_array($ride->status, ['open', 'full'], true)) {
            return back()->with('error', 'Only active rides can be confirmed.');
        }

        if ($ride->isConfirmed()) {
            return back()->with('info', 'This ride is already confirmed.');
        }

        $ride->update(['confirmed_at' => now()]);

        return back()->with('success', 'Ride confirmed! You can now end the ride when the trip finishes, and cancellation is disabled.');
    }

    public function cancel(
        Request $request,
        Ride $ride,
        SqliteImmediateTransaction $transaction,
        LoyaltyService $loyaltyService,
        TrustScoreService $trustScoreService,
        NotificationService $notificationService
    ) {
        abort_unless($ride->driver_id === $request->user()->id, 403, 'You can only cancel your own rides.');

        if ($ride->isConfirmed()) {
            return back()->with('error', 'Confirmed rides cannot be cancelled.');
        }

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $notifiedCount = $transaction->run(function () use ($ride, $validated, $loyaltyService, $trustScoreService, $notificationService): int {
            $ride->refresh();
            abort_unless(in_array($ride->status, ['open', 'full'], true), 409, 'This ride is no longer active.');
            abort_if($ride->isConfirmed(), 409, 'Confirmed rides cannot be cancelled.');

            $activeBookings = $ride->bookings()->whereIn('status', ['pending', 'confirmed'])->get();
            $ride->update(['status' => 'cancelled', 'available_seats' => 0]);

            $notified = $notificationService->notifyRideCancelled($ride->fresh(), $validated['cancellation_reason'] ?? null);

            foreach ($activeBookings as $booking) {
                $loyaltyService->refundRedeemedCashback($booking->fresh());
            }

            if ($ride->driver) {
                $trustScoreService->recalculateForUser($ride->driver, 'ride_cancelled');
            }

            return $notified;
        });

        return back()->with('success', "Ride cancelled. {$notifiedCount} confirmed/pending rider(s) notified.");
    }

    public function complete(
        Request $request,
        Ride $ride,
        SqliteImmediateTransaction $transaction,
        FareLedgerService $ledgerService,
        LoyaltyService $loyaltyService,
        TrustScoreService $trustScoreService,
        NotificationService $notificationService
    ) {
        abort_unless($ride->driver_id === $request->user()->id, 403);

        if (!$ride->isConfirmed()) {
            return back()->with('error', 'Please confirm the ride before ending it.');
        }

        $transaction->run(function () use ($ride, $ledgerService, $loyaltyService, $trustScoreService, $notificationService, $request): void {
            $ride->refresh();
            abort_unless(in_array($ride->status, ['open', 'full'], true), 409, 'This ride cannot be completed.');
            abort_unless($ride->isConfirmed(), 409, 'Please confirm the ride before ending it.');

            $confirmedBookings = $ride->bookings()->where('status', 'confirmed')->with('rider')->get();
            $ride->bookings()->where('status', 'pending')->update(['status' => 'cancelled', 'updated_at' => now()]);
            $ride->bookings()->where('status', 'confirmed')->update(['status' => 'completed', 'updated_at' => now()]);
            $ride->update(['status' => 'completed', 'available_seats' => 0]);
            $ledgerService->recordCompletedRide($ride);

            if ($ride->driver) {
                $trustScoreService->recalculateForUser($ride->driver, 'ride_completed');
            }

            foreach ($confirmedBookings as $booking) {
                $freshBooking = $booking->fresh();
                if ($freshBooking->rider) {
                    $loyaltyService->awardCompletionCashback($freshBooking);
                    $trustScoreService->recalculateForUser($freshBooking->rider, 'ride_completed');
                    $notificationService->notifyBookingStatusChange($freshBooking, 'completed', $request->user());
                }
            }
        });

        return redirect()->route('bookings.index')->with('success', 'Ride marked completed. You can now submit ratings under Past Bookings.');
    }

    public function book(
        Request $request,
        Ride $ride,
        FareCalculatorService $fareCalculator,
        SqliteImmediateTransaction $transaction,
        LoyaltyService $loyaltyService,
        NotificationService $notificationService,
        CarpoolSquadService $squadService
    ) {
        $user = $request->user();

        if ($ride->driver_id === $user->id) {
            return back()->with('error', 'You cannot book your own ride.');
        }
        abort_unless($user->isRider(), 403, 'Only rider accounts can request a seat.');

        $validated = $request->validate([
            'pickup_point_id' => ['nullable', 'integer', 'exists:pickup_points,id'],
            'loyalty_benefit' => ['nullable', 'in:auto,discount,cashback,cashback_redeem,none'],
        ]);

        [$error, $createdBooking, $freshRide] = $transaction->run(function () use ($ride, $user, $fareCalculator, $loyaltyService, $validated): array {
            $freshRide = Ride::query()->with(['driver', 'originPoint', 'destinationPoint'])->findOrFail($ride->id);
            $freshUser = $user->fresh();

            if ($freshRide->driver_id === $freshUser->id) {
                return ['You cannot book your own ride.', null, $freshRide];
            }
            if ($freshUser->isTrustRestricted()) {
                return [$freshUser->trust_warning_message ?: 'Your account is currently restricted due to a low trust score.', null, $freshRide];
            }
            if ($freshRide->same_gender_only && $freshRide->driver->gender !== $freshUser->gender) {
                return ['This ride is restricted to same-gender riders.', null, $freshRide];
            }
            if ($freshUser->same_gender_only && $freshRide->driver->gender !== $freshUser->gender) {
                return ['Your profile is set to Same-Gender-Only rides.', null, $freshRide];
            }
            if (Booking::query()->where('ride_id', $freshRide->id)->where('rider_id', $freshUser->id)->whereIn('status', ['pending', 'confirmed'])->exists()) {
                return ['You already have an active booking for this ride. You cannot book it again.', null, $freshRide];
            }
            if ($freshRide->status === 'full' || ($freshRide->status === 'open' && $freshRide->available_seats < 1)) {
                return ['This ride is full. Please choose another ride.', null, $freshRide];
            }
            if ($freshRide->status !== 'open' || !$freshRide->departure_time->isFuture()) {
                return ['This ride is no longer available.', null, $freshRide];
            }

            $pickupPointId = (int) ($validated['pickup_point_id'] ?? $freshRide->origin_point_id);
            $hasStops = $freshRide->stops()->exists();
            $allowedPickup = $hasStops
                ? $freshRide->stops()->where('pickup_point_id', $pickupPointId)->exists()
                : $pickupPointId === (int) $freshRide->origin_point_id;
            if (!$allowedPickup) {
                return ['Select an approved pickup point on this ride.', null, $freshRide];
            }

            $freshRide->available_seats--;
            if ($freshRide->available_seats === 0) {
                $freshRide->status = 'full';
            }
            $freshRide->save();

            $booking = Booking::create([
                'ride_id' => $freshRide->id,
                'rider_id' => $freshUser->id,
                'pickup_point_id' => $pickupPointId,
                'seats_booked' => 1,
                'distance_km' => $freshRide->distance_km,
                'calculated_fare_share' => $freshRide->currentPerSeatCost(1),
                'status' => 'pending',
            ]);

            $fareCalculator->recalculateRideBookingShares($freshRide);
            $loyaltyService->applyBookingBenefit($freshUser, $freshRide, $booking, $validated['loyalty_benefit'] ?? 'auto');
            $loyaltyService->syncDiscountsOnRide($freshRide);

            return [null, $booking->fresh(), $freshRide];
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        $driverTrustedIds = $squadService->getTrustedPeerUserIds($freshRide->driver);
        $isTrustedPeer = in_array($user->id, $driverTrustedIds, true);
        $notificationService->notifyNewRequest($createdBooking, $isTrustedPeer);

        return redirect()->route('bookings.index')->with('success', 'Seat requested! Your non-profit cost share updates dynamically as passengers join.');
    }

    private function createRideInstance($user, $vehicle, FareCalculatorService $fareCalculator, RouteDistance $route, array $validated, array $stopPointIds, float $toll, string $departureTime, ?int $scheduleId = null, ?string $scheduleDate = null): Ride
    {
        $calc = $fareCalculator->calculate(
            (float) $route->distance_km,
            (float) $vehicle->fuel_efficiency_km_per_unit,
            (float) $vehicle->fuel_price_per_unit,
            $toll,
            1
        );
        $ride = Ride::create([
            'driver_id' => $user->id,
            'schedule_id' => $scheduleId,
            'schedule_date' => $scheduleDate,
            'vehicle_id' => $vehicle->id,
            'origin_point_id' => $validated['origin_point_id'],
            'destination_point_id' => $validated['destination_point_id'],
            'departure_time' => $departureTime,
            'total_seats' => $vehicle->seat_capacity,
            'available_seats' => $vehicle->seat_capacity,
            'same_gender_only' => $validated['same_gender_only'],
            'fare_method' => $validated['fare_method'],
            'price_per_seat' => $validated['fare_method'] === 'driver_price' ? $validated['price_per_seat'] : null,
            'distance_km' => $calc['distance_km'],
            'fuel_efficiency_snapshot' => $vehicle->fuel_efficiency_km_per_unit,
            'fuel_price_snapshot' => $vehicle->fuel_price_per_unit,
            'estimated_fuel_cost' => $calc['fuel_cost_bdt'],
            'toll_cost' => $calc['toll_cost_bdt'],
            'total_non_profit_cost' => $calc['total_non_profit_cost_bdt'],
            'vehicle_summary' => $vehicle->summary,
            'status' => 'open',
        ]);

        foreach (array_merge([(int) $validated['origin_point_id']], $stopPointIds) as $index => $pickupPointId) {
            RideStop::create([
                'ride_id' => $ride->id,
                'pickup_point_id' => $pickupPointId,
                'stop_order' => $index + 1,
            ]);
        }

        return $ride;
    }
}
