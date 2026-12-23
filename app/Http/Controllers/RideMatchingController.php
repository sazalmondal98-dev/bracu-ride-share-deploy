<?php

/**
 * Controller: RideMatchingController (Module M2-1)
 *
 * What this file does:
 * Exposes REST API endpoints for Smart Ride Matching & Ranking and viewing recent
 * match logs.
 *
 * Why it exists:
 * Serves as the HTTP layer for Module M2-1, returning ranked rides with score
 * breakdowns so the React frontend can show the best match first.
 *
 * How it connects with other modules:
 * - Validates input using `RideMatchRequest` (M2-1).
 * - Delegates scoring and ranking to `RideMatchingService` (M2-1), which reads
 *   upcoming `Ride` records (M1-5) and logs results in `RideMatchLog` (M2-1).
 */

namespace App\Http\Controllers;

use App\Http\Requests\RideMatchRequest;
use App\Services\RideMatchingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RideMatchingController extends Controller
{
    public function __construct(
        private readonly RideMatchingService $rideMatchingService
    ) {}

    /**
     * POST /api/rides/match
     * Rank upcoming available rides from best match to lowest match.
     */
    public function match(RideMatchRequest $request): JsonResponse
    {
        $criteria = $request->validated();
        $criteria['user_id'] = $request->user()?->id ?? ($criteria['user_id'] ?? 1);

        $result = $this->rideMatchingService->findBestMatches($criteria);

        return response()->json([
            'success' => true,
            'message' => 'Smart ride matching completed successfully.',
            'count'   => $result['matches']->count(),
            'log_id'  => $result['log']->id,
            'data'    => $result['matches'],
        ]);
    }

    /**
     * GET /api/rides/match-history
     * View recent smart matching logs.
     */
    public function history(Request $request): JsonResponse
    {
        $userId = $request->query('user_id');
        $logs = $this->rideMatchingService->getMatchHistory($userId !== null ? (int) $userId : null);

        return response()->json([
            'success' => true,
            'message' => 'Match history retrieved successfully.',
            'data'    => $logs,
        ]);
    }

    // ==================== Web Blade Methods (M2-1 UI) ====================

    public function webIndex(Request $request): View
    {
        $userId = (int) ($request->user()?->id ?? 1);
        $history = $this->rideMatchingService->getMatchHistory($userId);
        $defaultDate = Carbon::tomorrow()->toDateString();

        return view('ride_matching.index', compact('history', 'defaultDate'));
    }

    public function webMatch(RideMatchRequest $request): View
    {
        $criteria = $request->validated();
        $criteria['user_id'] = $request->user()?->id ?? ($criteria['user_id'] ?? 1);

        $result = $this->rideMatchingService->findBestMatches($criteria);
        $matches = $result['matches'];
        $log = $result['log'];
        $history = $this->rideMatchingService->getMatchHistory((int) $criteria['user_id']);
        $defaultDate = $criteria['date'];

        return view('ride_matching.index', compact('matches', 'log', 'criteria', 'history', 'defaultDate'));
    }
}
