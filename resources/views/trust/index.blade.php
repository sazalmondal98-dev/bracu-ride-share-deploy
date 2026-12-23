@extends('layouts.app')
@section('title', 'Trust Score & Loyalty — Bracu Ride Share')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div>
        <h1 class="page-title">Trust Score, Verified Badge &amp; Loyalty</h1>
        <p class="text-[15px] text-slate-600 mt-1">Calculated automatically from rating, completed trips, cancellation rate, and complaints.</p>
    </div>
    <form method="POST" action="{{ route('trust.refresh') }}">
        @csrf
        <button class="btn-outline-navy shrink-0">
            <i class="bi bi-arrow-clockwise"></i><span>Recalculate Score</span>
        </button>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
    <div class="card-surface p-6">
        <div class="text-sm font-medium text-slate-500">Current Trust Score</div>
        <div class="flex items-baseline gap-2 mt-1">
            <span class="text-3xl font-extrabold text-[#0B1E3D]">{{ number_format($user->trust_score, 1) }}</span>
            <span class="text-slate-400">/ 100</span>
        </div>
        <div class="mt-3">
            @if($user->isTrustedVerified())
                <span class="badge-emerald"><i class="bi bi-patch-check-fill"></i> Verified Trusted Driver</span>
            @elseif($user->isTrustRestricted())
                <span class="badge-rose"><i class="bi bi-slash-circle"></i> Restricted</span>
            @elseif($user->isTrustWarned())
                <span class="badge-amber"><i class="bi bi-exclamation-triangle-fill"></i> Warning</span>
            @else
                <span class="badge-navy">Good Standing</span>
            @endif
        </div>
    </div>

    <div class="card-surface p-6">
        <div class="text-sm font-medium text-slate-500">Verified Badge Eligibility</div>
        @if($user->isDriver())
            @if($user->isTrustedVerified())
                <div class="font-semibold text-emerald-700 mt-1.5 flex items-center gap-1.5"><i class="bi bi-patch-check-fill"></i> Badge Active</div>
                <p class="text-sm text-slate-500 mt-1">Your rides receive priority placement in search results.</p>
            @else
                <div class="font-semibold text-slate-700 mt-1.5">Not Yet Earned</div>
                <p class="text-sm text-slate-500 mt-1">
                    Requires: Approved driver, Trust Score &ge; {{ config('trust.thresholds.verified_badge_min_score') }},
                    &ge; {{ config('trust.thresholds.verified_badge_min_completed_trips') }} completed trips,
                    and &le; {{ config('trust.thresholds.verified_badge_max_complaints') }} complaints.
                </p>
            @endif
        @elseif($user->isAdmin())
            <div class="font-semibold text-[#0B1E3D] mt-1.5">Administrator Account</div>
            <p class="text-sm text-slate-500 mt-1">Administrator accounts oversee driver verification and trust monitoring; verified badges apply to approved drivers.</p>
        @else
            <div class="font-semibold text-[#0B1E3D] mt-1.5">Rider Account</div>
            <p class="text-sm text-slate-500 mt-1">Verified badges apply to approved drivers; your trust score unlocks loyal-client rewards.</p>
        @endif
    </div>

    <div class="card-surface p-6">
        <div class="text-sm font-medium text-slate-500">Loyalty Cashback Balance</div>
        <div class="text-3xl font-extrabold text-emerald-600 mt-1">৳{{ number_format($user->loyalty_cashback_balance, 2) }}</div>
        <div class="text-sm mt-2">
            @if($isLoyal)
                <span class="badge-emerald">Loyal Client Active</span>
                <span class="text-slate-500 ml-1">Preference: {{ ucfirst($user->loyalty_preference) }}</span>
            @else
                <span class="text-slate-500">Complete {{ config('trust.loyalty.min_completed_trips') }}+ trips with score &ge; {{ config('trust.loyalty.min_trust_score') }} to unlock {{ config('trust.loyalty.discount_rate') * 100 }}% discount or cashback.</span>
            @endif
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="card-surface p-6">
        <h2 class="section-title flex items-center gap-2 mb-4">
            <i class="bi bi-speedometer2 text-amber-500"></i>
            <span>Trust Score Breakdown</span>
        </h2>
        <div class="divide-y divide-slate-200 text-[15px]">
            <div class="py-3 flex justify-between items-center gap-2">
                <span class="text-slate-600">
                    Average Rating ({{ $breakdown['metrics']['ratings_count'] > 0 ? number_format($breakdown['effective_rating'], 2) . ' / 5.0' : 'Neutral baseline ' . number_format($breakdown['effective_rating'], 1) . ' — awaiting trip ratings' }})
                </span>
                <strong class="text-emerald-600 shrink-0">+{{ number_format($breakdown['rating_points'], 2) }} / {{ config('trust.weights.rating_max') }}</strong>
            </div>
            <div class="py-3 flex justify-between items-center gap-2">
                <span class="text-slate-600">Completed Trips ({{ $breakdown['metrics']['completed_trips'] }})</span>
                <strong class="text-emerald-600 shrink-0">+{{ number_format($breakdown['trip_points'], 2) }} / {{ config('trust.weights.completed_trips_base') + config('trust.weights.completed_trips_bonus_cap') }}</strong>
            </div>
            <div class="py-3 flex justify-between items-center gap-2">
                <span class="text-slate-600">Cancellation Rate ({{ number_format($breakdown['metrics']['cancellation_rate'], 1) }}% across {{ $breakdown['metrics']['decided_trips'] }} decided trips)</span>
                <strong class="text-emerald-600 shrink-0">+{{ number_format($breakdown['reliability_points'], 2) }} / {{ config('trust.weights.cancellation_max') }}</strong>
            </div>
            <div class="py-3 flex justify-between items-center gap-2">
                <span class="text-slate-600">Complaints ({{ $breakdown['metrics']['complaints_count'] }} — from verified reports)</span>
                <strong class="{{ $breakdown['complaint_penalty'] > 0 ? 'text-rose-600' : 'text-slate-400' }} shrink-0">-{{ number_format($breakdown['complaint_penalty'], 2) }}</strong>
            </div>
            <div class="pt-3 flex justify-between items-center font-bold text-[#0B1E3D]">
                <span>Total Trust Score</span>
                <span>{{ number_format($breakdown['score'], 2) }} / 100</span>
            </div>
        </div>
    </div>

    <div class="card-surface p-6">
        <h2 class="section-title flex items-center gap-2 mb-3">
            <i class="bi bi-gift text-amber-500"></i>
            <span>Loyal Client Cashback / Discount Option</span>
        </h2>
        <p class="text-[15px] text-slate-600 mb-5">
            Eligible riders (&ge; {{ config('trust.loyalty.min_completed_trips') }} completed trips, trust score &ge; {{ config('trust.loyalty.min_trust_score') }}, good standing) receive either an instant
            <strong>{{ config('trust.loyalty.discount_rate') * 100 }}% discount</strong> per booking or
            <strong>{{ config('trust.loyalty.cashback_rate') * 100 }}% cashback</strong> credited on ride completion.
        </p>
        <form method="POST" action="{{ route('trust.loyalty-preference') }}">
            @csrf
            @method('PUT')
            <label class="form-label-base" for="loyalty_preference">Default Loyalty Benefit</label>
            <div class="flex flex-col sm:flex-row gap-3">
                <select name="loyalty_preference" id="loyalty_preference" class="form-select-base flex-1" required>
                    <option value="cashback" @selected($user->loyalty_preference === 'cashback')>Cashback Credit ({{ config('trust.loyalty.cashback_rate') * 100 }}% added to wallet on completion)</option>
                    <option value="discount" @selected($user->loyalty_preference === 'discount')>Instant Fare Discount ({{ config('trust.loyalty.discount_rate') * 100 }}% off seat fare)</option>
                </select>
                <button class="btn-navy shrink-0">Save Preference</button>
            </div>
        </form>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="card-surface overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 font-semibold text-[#0B1E3D]">Loyalty Cashback &amp; Discount History</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Amount</th>
                        <th class="px-5 py-3">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($loyaltyTransactions as $tx)
                        <tr>
                            <td class="px-5 py-3">{{ $tx->created_at->format('d M Y') }}</td>
                            <td class="px-5 py-3"><span class="badge-slate uppercase">{{ str_replace('_', ' ', $tx->type) }}</span></td>
                            <td class="px-5 py-3 font-semibold text-emerald-600">৳{{ number_format($tx->amount, 2) }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $tx->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">No loyalty transactions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-surface overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 font-semibold text-[#0B1E3D]">Trust Score Evaluation History</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Score</th>
                        <th class="px-5 py-3">Tier</th>
                        <th class="px-5 py-3">Reason</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-5 py-3">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="px-5 py-3 font-semibold">{{ number_format($log->score, 1) }}</td>
                            <td class="px-5 py-3"><span class="badge-slate uppercase">{{ $log->tier }}</span></td>
                            <td class="px-5 py-3 text-slate-600">{{ str_replace('_', ' ', $log->reason) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">No evaluation logs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
