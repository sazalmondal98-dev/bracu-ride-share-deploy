<?php

namespace App\Http\Controllers;

use App\Models\PickupPoint;
use App\Models\RouteDistance;
use App\Models\Vehicle;
use App\Services\FareCalculatorService;
use Illuminate\Http\Request;

class FareCalculatorController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load('vehicle');
        $pickupPoints = PickupPoint::orderBy('is_campus_gate')->orderBy('area')->get();
        $routeDistances = RouteDistance::with(['fromPoint', 'toPoint'])->get();

        // Build lookup map for instant client-side JS distance & toll lookup
        $distanceMatrix = $routeDistances->map(fn ($r) => [
            'from_id' => $r->from_point_id,
            'to_id' => $r->to_point_id,
            'distance_km' => (float) $r->distance_km,
            'default_toll_bdt' => (float) $r->default_toll_bdt,
        ])->values();

        return view('calculator.index', [
            'user' => $user,
            'pickupPoints' => $pickupPoints,
            'distanceMatrix' => $distanceMatrix,
            'defaultFuelPrices' => Vehicle::DEFAULT_FUEL_PRICES,
        ]);
    }

    public function estimate(Request $request, FareCalculatorService $fareCalculator)
    {
        $validated = $request->validate([
            'from_point_id' => ['required', 'exists:pickup_points,id', 'different:to_point_id'],
            'to_point_id' => ['required', 'exists:pickup_points,id'],
            'fuel_efficiency_km_per_unit' => ['required', 'numeric', 'min:2', 'max:80'],
            'fuel_price_per_unit' => ['required', 'numeric', 'min:10', 'max:500'],
            'toll_cost' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'passenger_count' => ['required', 'integer', 'min:1', 'max:12'],
            'include_driver' => ['nullable', 'boolean'],
        ]);

        $route = RouteDistance::findBetween((int) $validated['from_point_id'], (int) $validated['to_point_id']);

        if (!$route) {
            return response()->json([
                'error' => 'No predefined distance found between those two points. Ask an admin to add this route pair.',
            ], 422);
        }

        $toll = isset($validated['toll_cost']) ? (float) $validated['toll_cost'] : (float) $route->default_toll_bdt;

        $result = $fareCalculator->calculate(
            (float) $route->distance_km,
            (float) $validated['fuel_efficiency_km_per_unit'],
            (float) $validated['fuel_price_per_unit'],
            $toll,
            (int) $validated['passenger_count'],
            $request->boolean('include_driver')
        );

        return response()->json($result);
    }
}
