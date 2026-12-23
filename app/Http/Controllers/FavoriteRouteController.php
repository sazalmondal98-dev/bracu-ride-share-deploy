<?php

/**
 * Controller: FavoriteRouteController (Module M1-1)
 *
 * What this file does:
 * Exposes REST API endpoints for managing Favorite Routes, running one-click
 * searches from a saved route, and creating Quick Bookings.
 *
 * Why it exists:
 * Acts as the HTTP layer for Module M1-1, returning consistent JSON responses
 * that a React frontend can consume independently.
 *
 * How it connects with other modules:
 * - Validates input using `FavoriteRouteRequest` and `QuickBookingRequest`.
 * - Delegates all logic to `FavoriteRouteService` (M1-1).
 * - Indirectly queries `Ride` (M1-5) during one-click search and booking.
 */

namespace App\Http\Controllers;

use App\Http\Requests\FavoriteRouteRequest;
use App\Http\Requests\QuickBookingRequest;
use App\Models\FavoriteRoute;
use App\Services\FavoriteRouteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Carbon\Carbon;
use InvalidArgumentException;

class FavoriteRouteController extends Controller
{
    public function __construct(
        private readonly FavoriteRouteService $favoriteRouteService
    ) {}

    /**
     * GET /api/favorite-routes
     * List saved favorite routes for a user (defaults to demo user ID 1 until auth is wired).
     */
    public function index(Request $request): JsonResponse
    {
        $userId = (int) ($request->user()?->id ?? $request->query('user_id', 1));
        $routes = $this->favoriteRouteService->getUserRoutes($userId);

        return response()->json([
            'success' => true,
            'message' => 'Favorite routes retrieved successfully.',
            'data'    => $routes,
        ]);
    }

    /**
     * POST /api/favorite-routes
     * Save a new favorite route.
     */
    public function store(FavoriteRouteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()?->id ?? ($data['user_id'] ?? 1);

        $route = $this->favoriteRouteService->createRoute($data);

        return response()->json([
            'success' => true,
            'message' => 'Favorite route saved successfully.',
            'data'    => $route,
        ], 201);
    }

    /**
     * GET /api/favorite-routes/{id}
     * Show one favorite route.
     */
    public function show(int $id): JsonResponse
    {
        $route = FavoriteRoute::find($id);

        if (!$route) {
            return response()->json([
                'success' => false,
                'message' => 'Favorite route not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Favorite route retrieved successfully.',
            'data'    => $route,
        ]);
    }

    /**
     * PUT /api/favorite-routes/{id}
     * Update an existing favorite route.
     */
    public function update(FavoriteRouteRequest $request, int $id): JsonResponse
    {
        $route = FavoriteRoute::find($id);

        if (!$route) {
            return response()->json([
                'success' => false,
                'message' => 'Favorite route not found.',
            ], 404);
        }

        $updated = $this->favoriteRouteService->updateRoute($route, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Favorite route updated successfully.',
            'data'    => $updated,
        ]);
    }

    /**
     * DELETE /api/favorite-routes/{id}
     * Delete a saved favorite route.
     */
    public function destroy(int $id): JsonResponse
    {
        $route = FavoriteRoute::find($id);

        if (!$route) {
            return response()->json([
                'success' => false,
                'message' => 'Favorite route not found.',
            ], 404);
        }

        $this->favoriteRouteService->deleteRoute($route);

        return response()->json([
            'success' => true,
            'message' => 'Favorite route deleted successfully.',
        ]);
    }

    /**
     * GET /api/favorite-routes/{id}/quick-search
     * Perform a one-click ride search using the saved favorite route's details.
     */
    public function quickSearch(Request $request, int $id): JsonResponse
    {
        $route = FavoriteRoute::find($id);

        if (!$route) {
            return response()->json([
                'success' => false,
                'message' => 'Favorite route not found.',
            ], 404);
        }

        $date = $request->query('date');
        $rides = $this->favoriteRouteService->oneClickSearch($route, $date);

        return response()->json([
            'success' => true,
            'message' => 'One-click ride search completed successfully.',
            'data'    => [
                'favorite_route' => $route,
                'matching_rides' => $rides,
            ],
        ]);
    }

    /**
     * POST /api/quick-bookings
     * Reserve seats on a ride in one step.
     */
    public function quickBook(QuickBookingRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()?->id ?? ($data['user_id'] ?? 1);

        try {
            $booking = $this->favoriteRouteService->quickBook($data);

            return response()->json([
                'success' => true,
                'message' => 'Ride booked successfully.',
                'data'    => $booking,
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * GET /api/quick-bookings
     * List quick bookings for a user.
     */
    public function bookings(Request $request): JsonResponse
    {
        $userId = (int) ($request->user()?->id ?? $request->query('user_id', 1));
        $bookings = $this->favoriteRouteService->getUserBookings($userId);

        return response()->json([
            'success' => true,
            'message' => 'Quick bookings retrieved successfully.',
            'data'    => $bookings,
        ]);
    }

    // ==================== Web Blade Methods (M1-1 UI) ====================

    public function webIndex(Request $request): View
    {
        $userId = (int) ($request->user()?->id ?? 1);
        $routes = $this->favoriteRouteService->getUserRoutes($userId);
        $bookings = $this->favoriteRouteService->getUserBookings($userId);
        $defaultDate = Carbon::tomorrow()->toDateString();

        return view('favorite_routes.index', compact('routes', 'bookings', 'defaultDate'));
    }

    public function webStore(FavoriteRouteRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()?->id ?? ($data['user_id'] ?? 1);

        $this->favoriteRouteService->createRoute($data);

        return redirect()->route('favorite-routes.index')->with('success', 'Favorite route added successfully!');
    }

    public function webEdit(int $id): View
    {
        $route = FavoriteRoute::findOrFail($id);
        return view('favorite_routes.edit', compact('route'));
    }

    public function webUpdate(FavoriteRouteRequest $request, int $id): RedirectResponse
    {
        $route = FavoriteRoute::findOrFail($id);
        $this->favoriteRouteService->updateRoute($route, $request->validated());

        return redirect()->route('favorite-routes.index')->with('success', 'Favorite route updated successfully!');
    }

    public function webDestroy(int $id): RedirectResponse
    {
        $route = FavoriteRoute::findOrFail($id);
        $this->favoriteRouteService->deleteRoute($route);

        return redirect()->route('favorite-routes.index')->with('success', 'Favorite route deleted successfully!');
    }

    public function webQuickSearch(Request $request, int $id): View
    {
        $userId = (int) ($request->user()?->id ?? 1);
        $selectedRoute = FavoriteRoute::findOrFail($id);
        $searchDate = $request->query('date') ?: null;

        $routes = $this->favoriteRouteService->getUserRoutes($userId);
        $bookings = $this->favoriteRouteService->getUserBookings($userId);
        $matchingRides = $this->favoriteRouteService->oneClickSearch($selectedRoute, $searchDate);
        $defaultDate = $searchDate ?? Carbon::tomorrow()->toDateString();

        return view('favorite_routes.index', compact(
            'routes',
            'bookings',
            'selectedRoute',
            'matchingRides',
            'searchDate',
            'defaultDate'
        ));
    }

    public function webQuickBook(QuickBookingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()?->id ?? ($data['user_id'] ?? 1);

        try {
            $booking = $this->favoriteRouteService->quickBook($data);

            return redirect()->route('favorite-routes.index')->with(
                'success',
                "Quick booking #{$booking->id} confirmed! Total fare: ৳" . number_format($booking->total_fare, 2)
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->route('favorite-routes.index')->with('error', $e->getMessage());
        }
    }
}
