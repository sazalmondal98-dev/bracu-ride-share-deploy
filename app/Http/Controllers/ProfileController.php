<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Services\FareCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->load(['vehicle', 'paymentMethod']);
        $averageRating = $user->averageRating();
        $ratingCount = $user->ratingCount();
        $receivedRatings = $user->approvedRatingsReceived()
            ->with(['rater', 'ride.originPoint', 'ride.destinationPoint'])
            ->latest()
            ->take(10)
            ->get();

        return view('profile.edit', [
            'user' => $user,
            'defaultFuelPrices' => Vehicle::DEFAULT_FUEL_PRICES,
            'averageRating' => $averageRating,
            'ratingCount' => $ratingCount,
            'receivedRatings' => $receivedRatings,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'home_area' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:male,female,other'],
            'same_gender_only' => ['nullable', 'boolean'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:60'],
            'emergency_contact_email' => ['nullable', 'email', 'max:120'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'home_area' => $validated['home_area'],
            'gender' => $validated['gender'],
            'same_gender_only' => $request->boolean('same_gender_only'),
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
            'emergency_contact_relation' => $validated['emergency_contact_relation'] ?? null,
            'emergency_contact_email' => $validated['emergency_contact_email'] ?? null,
        ]);

        return back()->with('success', 'Personal details, emergency contact, and ride preferences updated.');
    }

    public function updatePaymentMethod(Request $request)
    {
        $validated = $request->validate([
            'method' => ['required', 'in:bkash,nagad,cash_on_hand'],
            'wallet_identifier' => ['nullable', 'required_if:method,bkash,nagad', 'string', 'max:20', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
        ]);

        $walletIdentifier = in_array($validated['method'], ['bkash', 'nagad'], true)
            ? preg_replace('/[\s()-]/', '', $validated['wallet_identifier'])
            : null;

        $request->user()->paymentMethod()->updateOrCreate([], [
            'method' => $validated['method'],
            'wallet_identifier' => $walletIdentifier,
        ]);

        return back()->with('success', 'Preferred reimbursement method saved.');
    }

    public function updateVehicle(Request $request, FareCalculatorService $fareCalculator)
    {
        $user = $request->user();

        if (!$user->isDriver()) {
            abort(403, 'Only driver accounts can manage vehicle information.');
        }

        $existingVehicleId = optional($user->vehicle)->id;

        $validated = $request->validate([
            'type' => ['required', 'string', 'max:50'],
            'model_name' => ['nullable', 'string', 'max:80'],
            'plate_number' => [
                'required',
                'string',
                'max:40',
                Rule::unique('vehicles', 'plate_number')->ignore($existingVehicleId),
            ],
            'seat_capacity' => ['required', 'integer', 'min:1', 'max:12'],
            'color' => ['required', 'string', 'max:40'],
            'fuel_type' => ['required', 'in:octane,petrol,diesel,cng,hybrid'],
            'fuel_efficiency_km_per_unit' => ['required', 'numeric', 'min:2', 'max:80'],
            'fuel_price_per_unit' => ['required', 'numeric', 'min:10', 'max:500'],
        ]);

        $vehicle = Vehicle::updateOrCreate(
            ['user_id' => $user->id],
            [
                'type' => $validated['type'],
                'model_name' => $validated['model_name'] ?? null,
                'plate_number' => strtoupper($validated['plate_number']),
                'seat_capacity' => $validated['seat_capacity'],
                'color' => $validated['color'],
                'fuel_type' => $validated['fuel_type'],
                'fuel_efficiency_km_per_unit' => $validated['fuel_efficiency_km_per_unit'],
                'fuel_price_per_unit' => $validated['fuel_price_per_unit'],
            ]
        );

        // Immediately propagate vehicle & fuel profile changes to all future rides
        $updatedRidesCount = $fareCalculator->syncVehicleUpdatesToFutureRides($vehicle);

        return back()->with(
            'success',
            "Vehicle details & fuel efficiency profile saved! Applied immediately to {$updatedRidesCount} upcoming ride(s)."
        );
    }
}
