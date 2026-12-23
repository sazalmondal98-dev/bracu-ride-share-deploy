<?php

/**
 * Controller: RideSearchController (Module M1-5)
 *
 * What this file does:
 * Exposes REST API endpoints to list upcoming available rides, inspect a single
 * ride, and search/filter rides by route, date, time, price, seats, rating, and
 * gender preference.
 *
 * Why it exists:
 * Provides the HTTP API entry point for Module M1-5 (Ride Search & Filter).
 *
 * How it connects with other modules:
 * - Validates search filters using `RideSearchRequest` (M1-5).
 * - Delegates filtering to `RideSearchService` (M1-5), which queries `Ride`.
 */

namespace App\Http\Controllers;

use App\Http\Requests\RideSearchRequest;
use App\Models\Ride;
use App\Services\RideSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class RideSearchController extends Controller
{
    public function __construct(
        private readonly RideSearchService $rideSearchService
    ) {}

    /**
     * GET /api/rides
     * List all upcoming rides with available seats.
     */
    public function index(): JsonResponse
    {
        $rides = $this->rideSearchService->getUpcomingRides();

        return response()->json([
            'success' => true,
            'message' => 'Upcoming available rides retrieved successfully.',
            'data'    => $rides,
        ]);
    }

    /**
     * GET /api/rides/search
     * Search & filter upcoming available rides.
     */
    public function search(RideSearchRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $rides = $this->rideSearchService->search($filters);

        return response()->json([
            'success' => true,
            'message' => 'Ride search completed successfully.',
            'filters' => $filters,
            'count'   => $rides->count(),
            'data'    => $rides,
        ]);
    }

    /**
     * GET /api/rides/{id}
     * View details of a single ride.
     */
    public function show(int $id): JsonResponse
    {
        $ride = Ride::find($id);

        if (!$ride) {
            return response()->json([
                'success' => false,
                'message' => 'Ride not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ride details retrieved successfully.',
            'data'    => $ride,
        ]);
    }

    // ==================== Web Blade Method (M1-5 UI) ====================

    public function webIndex(RideSearchRequest $request): View
    {
        $filters = $request->validated();
        $hasFilters = collect($filters)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();

        $rides = $hasFilters
            ? $this->rideSearchService->search($filters)
            : $this->rideSearchService->getUpcomingRides();

        return view('ride_search.index', compact('rides', 'filters', 'hasFilters'));
    }
}
