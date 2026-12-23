<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LoyaltyService;
use App\Services\TrustScoreService;
use Illuminate\Http\Request;

class TrustScoreController extends Controller
{
    public function index(Request $request, TrustScoreService $trustScoreService, LoyaltyService $loyaltyService)
    {
        $user = $trustScoreService->recalculateForUser($request->user(), 'hub_view');
        $breakdown = $trustScoreService->breakdownForUser($user);
        $logs = $user->trustScoreLogs()->take(15)->get();
        $loyaltyTransactions = $user->loyaltyTransactions()->take(20)->get();
        $isLoyal = $loyaltyService->isEligible($user);

        $monitoredUsers = $user->isAdmin()
            ? User::where('role', '!=', 'admin')
                ->orderBy('trust_score')
                ->get()
            : collect();

        return view('trust.index', compact(
            'user',
            'breakdown',
            'logs',
            'loyaltyTransactions',
            'isLoyal',
            'monitoredUsers'
        ));
    }

    public function refresh(Request $request, TrustScoreService $trustScoreService)
    {
        $trustScoreService->recalculateForUser($request->user(), 'manual_refresh');

        return back()->with('success', 'Trust score recalculated from your latest trip records.');
    }

    public function updateLoyaltyPreference(Request $request)
    {
        $validated = $request->validate([
            'loyalty_preference' => ['required', 'in:cashback,discount'],
        ]);

        $request->user()->update([
            'loyalty_preference' => $validated['loyalty_preference'],
        ]);

        return back()->with('success', 'Loyalty reward preference updated to ' . ucfirst($validated['loyalty_preference']) . '.');
    }

    public function recalculateForUser(Request $request, User $user, TrustScoreService $trustScoreService)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $trustScoreService->recalculateForUser($user, 'admin_review');

        return back()->with('success', "Recalculated trust score for {$user->name}.");
    }
}
