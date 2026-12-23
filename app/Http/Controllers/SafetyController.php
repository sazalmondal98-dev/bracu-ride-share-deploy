<?php

/**
 * Controller: SafetyController (Module 3 Feature 4)
 *
 * Manages Emergency Contacts, Same-Gender-Only ride preferences,
 * sharing live ride details (driver name, vehicle plate, route) with emergency contacts,
 * and viewing read-only shared trip safety cards.
 */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\RideSafetyShare;
use App\Models\SystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SafetyController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $activeBookings = Booking::with(['ride.driver', 'ride.vehicle', 'ride.originPoint', 'ride.destinationPoint', 'rider'])
            ->where(function ($q) use ($user) {
                if ($user->isDriver()) {
                    $q->whereHas('ride', fn ($rq) => $rq->where('driver_id', $user->id));
                } else {
                    $q->where('rider_id', $user->id);
                }
            })
            ->whereIn('status', ['pending', 'confirmed'])
            ->latest()
            ->get();

        $safetyShares = $user->rideSafetyShares()->with('ride')->take(15)->get();

        return view('safety.index', compact('user', 'activeBookings', 'safetyShares'));
    }

    public function updateEmergencyContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'emergency_contact_name' => ['required', 'string', 'max:120'],
            'emergency_contact_phone' => ['required', 'string', 'max:30'],
            'emergency_contact_relation' => ['required', 'string', 'max:60'],
            'emergency_contact_email' => ['nullable', 'email', 'max:120'],
            'same_gender_only' => ['nullable', 'boolean'],
        ]);

        $request->user()->update([
            'emergency_contact_name' => $validated['emergency_contact_name'],
            'emergency_contact_phone' => $validated['emergency_contact_phone'],
            'emergency_contact_relation' => $validated['emergency_contact_relation'],
            'emergency_contact_email' => $validated['emergency_contact_email'] ?? null,
            'same_gender_only' => $request->boolean('same_gender_only'),
        ]);

        return back()->with('success', 'Emergency contact and safety preferences saved successfully.');
    }

    public function shareBookingDetails(Request $request, Booking $booking): RedirectResponse
    {
        $user = $request->user();
        $booking->load(['ride.driver', 'ride.vehicle', 'ride.originPoint', 'ride.destinationPoint']);
        $ride = $booking->ride;

        if ($booking->rider_id !== $user->id && $ride->driver_id !== $user->id) {
            abort(403, 'You can only share details for your own bookings.');
        }

        if (!$user->hasEmergencyContact()) {
            return redirect()->route('safety.index')->with(
                'error',
                'Please save an emergency contact first before sharing ride details.'
            );
        }

        $token = Str::random(40);
        $routeSummary = "{$ride->originPoint->name} → {$ride->destinationPoint->name}";
        $verifiedText = $ride->driver_verified ? 'Verified BRACU Driver' : 'Unverified Driver';
        $shareUrl = route('safety.shared.show', $token);

        $message = "BRACU Ride Share Safety Update from {$user->name}: "
            . "Route: {$routeSummary} | "
            . "Departure: " . $ride->departure_time->format('d M Y, h:i A') . " | "
            . "Driver: {$ride->driver->name} ({$verifiedText}) | "
            . "Vehicle Plate: {$ride->vehicle_plate} ({$ride->vehicle_summary}) | "
            . "Live Trip Card: {$shareUrl}";

        $share = RideSafetyShare::create([
            'user_id' => $user->id,
            'booking_id' => $booking->id,
            'ride_id' => $ride->id,
            'contact_name' => $user->emergency_contact_name,
            'contact_phone' => $user->emergency_contact_phone,
            'contact_relation' => $user->emergency_contact_relation,
            'driver_name' => $ride->driver->name,
            'driver_verified' => $ride->driver_verified,
            'vehicle_plate' => $ride->vehicle_plate,
            'vehicle_summary' => $ride->vehicle_summary,
            'route_summary' => $routeSummary,
            'departure_time' => $ride->departure_time,
            'share_token' => $token,
            'shared_message' => $message,
            'shared_at' => now(),
        ]);

        SystemNotification::notify(
            $user->id,
            'Ride Details Shared with Emergency Contact',
            "Trip details ({$routeSummary}, Driver: {$ride->driver->name}, Plate: {$ride->vehicle_plate}) prepared and logged for {$user->emergency_contact_name} ({$user->emergency_contact_phone}).",
            'success',
            'safety',
            $ride->id,
            true,
            7
        );

        return redirect()->route('safety.index')
            ->with('success', "Ride safety details logged for {$user->emergency_contact_name}! You can copy or send the live trip link below.")
            ->with('latest_share_id', $share->id);
    }

    public function showSharedTrip(string $token): View
    {
        $share = RideSafetyShare::with('user')->where('share_token', $token)->firstOrFail();

        return view('safety.shared', compact('share'));
    }
}
