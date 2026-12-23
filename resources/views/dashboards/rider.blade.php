@extends('layouts.app')
@section('title', 'Rider Dashboard — Bracu Ride Share')

@section('content')
@php
    $riderInitials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp
{{-- Compact Welcome Hero Banner --}}
<div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0B1E3D] via-[#0F2942] to-[#163A63] text-white p-6 sm:p-7 mb-6 shadow-md">
    <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-amber-400/15 blur-3xl pointer-events-none"></div>
    <div class="relative flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div class="space-y-3 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-400/30 text-amber-300 text-xs font-semibold">
                <i class="bi bi-compass-fill"></i>
                <span>Rider Commute Hub</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Welcome back, {{ $user->name }}</h1>
            <p class="text-sm sm:text-[15px] text-slate-200 leading-relaxed">
                Find verified BRACU peers heading to Merul Badda, split fuel fairly with 0% profit, and ride safely.
            </p>
            <div class="flex flex-wrap items-center gap-3 pt-1">
                <a href="{{ route('ride-search.index') }}"
                   class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl font-bold text-sm bg-amber-400 hover:bg-amber-300 text-[#0B1E3D] shadow-sm transition">
                    <i class="bi bi-search"></i>
                    <span>Find a Ride</span>
                </a>
                <span class="text-xs sm:text-sm text-slate-300 flex items-center gap-2">
                    <span>Home Area: <strong class="text-white">{{ $user->home_area ?? 'Not set' }}</strong></span>
                    <span>&bull;</span>
                    <a href="{{ route('users.ratings', $user) }}" class="inline-flex items-center gap-1 text-amber-300 hover:text-amber-200 font-medium">
                        <i class="bi bi-star-fill"></i>
                        <span>{{ $user->ratingCount() > 0 ? number_format($user->averageRating(), 2) : 'New' }}</span>
                    </a>
                </span>
            </div>
        </div>

        {{-- Rider Campus Commute Illustration --}}
        <div class="hidden md:block w-56 lg:w-64 shrink-0">
            <svg viewBox="0 0 260 140" class="w-full h-auto" role="img" aria-label="Campus commute and ride search illustration">
                <rect x="8" y="10" width="244" height="120" rx="18" fill="rgba(255,255,255,0.08)" stroke="rgba(255,255,255,0.16)" stroke-width="1.2"/>
                <path d="M 38 96 C 85 44, 165 44, 218 86" fill="none" stroke="rgba(245,158,11,0.35)" stroke-width="6" stroke-linecap="round"/>
                <path d="M 38 96 C 85 44, 165 44, 218 86" fill="none" stroke="#F59E0B" stroke-width="2.5" stroke-dasharray="6 5" stroke-linecap="round"/>
                {{-- Origin Pin --}}
                <circle cx="38" cy="96" r="11" fill="rgba(245,158,11,0.25)"/>
                <circle cx="38" cy="96" r="5.5" fill="#F59E0B" stroke="#FFFFFF" stroke-width="2"/>
                {{-- Car Icon --}}
                <rect x="108" y="42" width="44" height="28" rx="12" fill="#FFFFFF"/>
                <path d="M119 59l2-5a2 2 0 0 1 1.9-1.3h14.2a2 2 0 0 1 1.9 1.3l2 5m-22 0h22m-22 0v3.5a1 1 0 0 0 1 1h1.5a1 1 0 0 0 1-1V62h15v1.5a1 1 0 0 0 1 1h1.5a1 1 0 0 0 1-1V59" fill="none" stroke="#0B1E3D" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                {{-- BRACU Campus Gate Marker --}}
                <path d="M218 58c-8 0-14.5 6.2-14.5 14 0 9.6 14.5 22 14.5 22s14.5-12.4 14.5-22c0-7.8-6.5-14-14.5-14z" fill="#10B981" stroke="#FFFFFF" stroke-width="2"/>
                <circle cx="218" cy="71.5" r="4" fill="#FFFFFF"/>
                <text x="218" y="112" text-anchor="middle" fill="#D1FAE5" font-size="9.5" font-weight="700" font-family="Plus Jakarta Sans, sans-serif">BRACU Gate</text>
            </svg>
        </div>
    </div>
</div>

{{-- Quick Secondary Actions --}}
<div class="flex flex-wrap items-center justify-between gap-3 mb-7">
    <span class="text-sm font-semibold text-slate-500 uppercase tracking-wider">Quick Actions</span>
    <div class="flex flex-wrap gap-2.5">
        <a href="{{ route('ride-matching.index') }}" class="btn-amber">
            <i class="bi bi-stars"></i><span>Smart Match</span>
        </a>
        <a href="{{ route('calculator.index') }}" class="btn-outline-navy">
            <i class="bi bi-calculator"></i><span>Estimate Fare</span>
        </a>
        <a href="{{ route('safety.index') }}" class="btn-outline-navy">
            <i class="bi bi-shield-check text-emerald-600"></i><span>Safety</span>
        </a>
    </div>
</div>

{{-- Summary Stat Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="card-surface p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <span class="text-sm font-medium text-slate-500">Active / Completed</span>
                <span class="w-9 h-9 rounded-xl bg-[#0B1E3D]/10 text-[#0B1E3D] flex items-center justify-center">
                    <i class="bi bi-ticket-perforated-fill"></i>
                </span>
            </div>
            <div class="text-2xl font-bold text-[#0B1E3D]">
                {{ $activeBookingsCount }}
                <span class="text-base font-medium text-emerald-600">/ {{ $completedTripsCount }} done</span>
            </div>
        </div>
        <a href="{{ route('bookings.index') }}" class="text-sm font-semibold text-[#0B1E3D] hover:text-amber-600 mt-4 inline-flex items-center gap-1">
            View Current &amp; Past <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="card-surface p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <span class="text-sm font-medium text-slate-500">Trust &amp; Cashback</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="bi bi-patch-check-fill"></i>
                </span>
            </div>
            <div class="text-xl font-bold text-[#0B1E3D]">
                {{ number_format($user->trust_score, 1) }}/100
                <span class="text-emerald-600 font-bold ml-1">&bull; ৳{{ number_format($user->loyalty_cashback_balance, 2) }}</span>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                {{ $user->isLoyalClient() ? 'Loyal Client (' . ucfirst($user->loyalty_preference) . ')' : 'Complete 3+ trips to unlock rewards' }}
            </p>
        </div>
        <a href="{{ route('trust.index') }}" class="text-sm font-semibold text-[#0B1E3D] hover:text-amber-600 mt-4 inline-flex items-center gap-1">
            Manage Rewards <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="card-surface p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <span class="text-sm font-medium text-slate-500">Ride Preferences</span>
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="bi bi-sliders"></i>
                </span>
            </div>
            <div class="text-base font-semibold text-[#0B1E3D]">
                {{ $user->same_gender_only ? 'Same-Gender Drivers Only' : 'All Verified Drivers' }}
            </div>
            <p class="text-sm text-slate-500 mt-1">Privacy &amp; matching filter</p>
        </div>
        <a href="{{ route('profile.edit') }}" class="text-sm font-semibold text-[#0B1E3D] hover:text-amber-600 mt-4 inline-flex items-center gap-1">
            Update Preferences <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="card-surface p-6 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <span class="text-sm font-medium text-slate-500">Emergency Contact</span>
                <span class="w-9 h-9 rounded-xl {{ $user->hasEmergencyContact() ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }} flex items-center justify-center">
                    <i class="bi bi-shield-fill-check"></i>
                </span>
            </div>
            @if($user->hasEmergencyContact())
                <div class="text-base font-semibold text-emerald-700 truncate">{{ $user->emergency_contact_name }}</div>
                <div class="text-sm text-slate-500">{{ $user->emergency_contact_phone }}</div>
            @else
                <div class="text-base font-semibold text-amber-600">Not Configured</div>
                <div class="text-sm text-slate-500">Add a contact for trip sharing</div>
            @endif
        </div>
        <div class="flex items-center justify-between gap-2 mt-4 text-sm font-semibold">
            <a href="{{ route('safety.index') }}" class="text-[#0B1E3D] hover:text-amber-600">Safety &rarr;</a>
            <a href="{{ route('fare-ledger.index') }}" class="text-[#0B1E3D] hover:text-amber-600">Fare Ledger &rarr;</a>
        </div>
    </div>
</div>

{{-- Upcoming Rides Section --}}
<div class="flex items-center justify-between gap-3 mb-5">
    <div>
        <h2 class="section-title">Upcoming Rides to BRACU</h2>
        <p class="text-sm text-slate-500">Trusted Squad &amp; Buddy drivers are highlighted first.</p>
    </div>
    <a href="{{ route('rides.index') }}" class="text-[15px] font-semibold text-[#0B1E3D] hover:text-amber-600 inline-flex items-center gap-1">
        See all available rides <i class="bi bi-arrow-right"></i>
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @forelse($availableRides as $ride)
        @php $isTrustedDriver = in_array($ride->driver_id, $trustedPeerIds ?? [], true); @endphp
        <div class="card-surface-hover p-6 flex flex-col justify-between {{ $isTrustedDriver ? 'ring-2 ring-amber-400/70' : '' }}">
            <div>
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-lg font-bold text-[#0B1E3D]">
                                {{ $ride->originPoint->name ?? 'Origin' }} &rarr; {{ $ride->destinationPoint->name ?? 'BRACU' }}
                            </h3>
                            @if($isTrustedDriver)
                                <span class="badge-navy"><i class="bi bi-people-fill"></i> Squad / Buddy</span>
                            @endif
                        </div>
                        <div class="text-sm text-slate-500 mt-1 flex flex-wrap items-center gap-2">
                            <span><i class="bi bi-clock me-1 text-amber-500"></i>{{ $ride->departure_time->format('d M Y, h:i A') }}</span>
                            @if($ride->same_gender_only)
                                <span class="badge-amber">Same-Gender Only</span>
                            @endif
                        </div>
                    </div>
                    <span class="badge-emerald shrink-0">{{ $ride->distance_km }} km</span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2 mb-4 text-[15px]">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-slate-500">Driver:</span>
                        @if($ride->driver)
                            <a href="{{ route('users.ratings', $ride->driver) }}" class="font-semibold text-[#0B1E3D] hover:text-amber-600">{{ $ride->driver->name }}</a>
                            <span class="badge-slate">
                                <i class="bi bi-star-fill text-amber-400"></i>
                                {{ $ride->driver->ratingCount() > 0 ? number_format($ride->driver->averageRating(), 2) : 'New' }}
                            </span>
                            @if($ride->driver_verified || $ride->driver->isTrustedVerified())
                                <span class="badge-emerald"><i class="bi bi-patch-check-fill"></i> Verified ({{ number_format($ride->driver->trust_score, 0) }})</span>
                            @else
                                <span class="badge-slate">Trust {{ number_format($ride->driver->trust_score, 0) }}</span>
                            @endif
                        @else
                            <span class="font-semibold">Driver</span>
                        @endif
                    </div>
                    @if($ride->driver && !$user->canViewContactOf($ride->driver))
                        <div class="text-xs text-slate-500"><i class="bi bi-lock-fill me-1"></i>Contact hidden until booked</div>
                    @endif
                    <div class="text-sm text-slate-700">
                        <span class="text-slate-500">Vehicle:</span>
                        <code>{{ $ride->vehicle_plate }}</code>
                        <span class="text-slate-500">({{ $ride->vehicle_summary }})</span>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200/80 mb-5 text-sm">
                    @if($ride->fare_method === 'driver_price')
                        Driver-defined price per seat: <strong class="text-emerald-700 text-base">৳{{ number_format($ride->price_per_seat, 2) }}</strong>
                    @else
                        <div class="text-slate-600">
                            Total Trip Cost: <strong class="text-slate-900">৳{{ number_format($ride->total_non_profit_cost, 2) }}</strong>
                            (Fuel ৳{{ number_format($ride->estimated_fuel_cost, 2) }} + Toll ৳{{ number_format($ride->toll_cost, 2) }})
                        </div>
                        <div class="mt-0.5 text-slate-700">
                            Your Estimated Share: <strong class="text-emerald-700 text-base">৳{{ number_format($ride->currentPerSeatCost(1), 2) }}</strong>
                        </div>
                    @endif
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <span class="badge-navy self-start sm:self-center">{{ $ride->available_seats }} seat(s) left</span>
                <form method="POST" action="{{ route('rides.book', $ride) }}" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-2.5 flex-1 sm:justify-end">
                    @csrf
                    <div class="flex-1 sm:max-w-[210px]">
                        <label class="block text-xs font-medium text-slate-500 mb-1" for="dashboard-pickup-{{ $ride->id }}">Pickup point</label>
                        <select class="form-select-base min-h-[40px] py-1.5 text-sm" name="pickup_point_id" id="dashboard-pickup-{{ $ride->id }}" required>
                            @forelse($ride->stops as $stop)
                                <option value="{{ $stop->pickup_point_id }}">{{ $stop->pickupPoint->display_label }}</option>
                            @empty
                                <option value="{{ $ride->origin_point_id }}">{{ $ride->originPoint->display_label }}</option>
                            @endforelse
                        </select>
                    </div>
                    <button type="button"
                            class="btn-navy min-h-[40px] px-4 py-2 text-sm whitespace-nowrap open-book-safety-modal"
                            data-ride-id="{{ $ride->id }}"
                            data-action="{{ route('rides.book', $ride) }}"
                            data-route="{{ $ride->originPoint->name }} → {{ $ride->destinationPoint->name }}"
                            data-time="{{ $ride->departure_time->format('d M Y, h:i A') }}"
                            data-driver="{{ $ride->driver->name ?? 'Driver' }}"
                            data-verified="{{ ($ride->driver_verified || ($ride->driver && $ride->driver->isTrustedVerified())) ? '1' : '0' }}"
                            data-plate="{{ $ride->vehicle_plate }}"
                            data-vehicle="{{ $ride->vehicle_summary }}"
                            data-share="৳{{ number_format($ride->currentPerSeatCost(1), 2) }}">
                        Review &amp; Request Seat
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="lg:col-span-2 card-surface p-10 text-center">
            <img src="{{ asset('images/theme/empty-rides.svg') }}" alt="No matching upcoming rides" class="w-40 h-auto mx-auto mb-4">
            <h3 class="text-lg font-semibold text-[#0B1E3D]">No matching upcoming rides right now</h3>
            <p class="text-[15px] text-slate-500 mt-1">Check back soon or adjust your route preferences.</p>
        </div>
    @endforelse
</div>

{{-- Module 3 Feature 4: Pre-Booking Driver Verification & Vehicle Plate Confirmation Modal --}}
<div id="bookSafetyModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="safetyModalTitle" aria-hidden="true">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-lg w-full overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 bg-slate-50 border-b border-slate-200">
            <h3 id="safetyModalTitle" class="text-lg font-bold text-[#0B1E3D] flex items-center gap-2">
                <i class="bi bi-shield-check text-emerald-600"></i>
                <span>Verify Driver &amp; Vehicle Before Booking</span>
            </h3>
            <button type="button" id="closeSafetyModalBtn" aria-label="Close modal" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                <i class="bi bi-x-lg text-lg"></i>
            </button>
        </div>
        <div class="p-6 space-y-4 text-[15px]">
            <div class="space-y-1.5">
                <div><span class="text-slate-500">Route:</span> <strong id="modalRideRoute" class="text-[#0B1E3D]"></strong></div>
                <div><span class="text-slate-500">Departure:</span> <strong id="modalRideTime"></strong></div>
                <div><span class="text-slate-500">Pickup Point:</span> <strong id="modalRidePickup"></strong></div>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-slate-500">Driver:</span>
                    <strong id="modalRideDriver" class="text-[#0B1E3D]"></strong>
                    <span id="modalDriverVerifiedBadge" class="badge-emerald"><i class="bi bi-patch-check-fill"></i> Verified BRACU Driver</span>
                </div>
                <div><span class="text-slate-500">Vehicle Plate:</span> <code id="modalVehiclePlate" class="text-base font-bold"></code></div>
                <div class="text-sm text-slate-600" id="modalVehicleSummary"></div>
            </div>
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
                <span class="font-medium text-emerald-900">Estimated Non-Profit Share</span>
                <strong class="text-lg font-bold text-emerald-700" id="modalRideShare"></strong>
            </div>
        </div>
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex justify-end gap-3">
            <button type="button" id="cancelSafetyModalBtn" class="btn-outline-navy min-h-[40px] py-2 text-sm">Cancel</button>
            <form id="modalBookForm" method="POST">
                @csrf
                <input type="hidden" name="pickup_point_id" id="modalPickupInput">
                <button type="submit" class="btn-navy min-h-[40px] py-2 text-sm">
                    <i class="bi bi-check-circle"></i><span>Confirm Seat Request</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('bookSafetyModal');
    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
    };
    const openModal = () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
    };

    document.getElementById('closeSafetyModalBtn')?.addEventListener('click', closeModal);
    document.getElementById('cancelSafetyModalBtn')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal?.classList.contains('hidden')) closeModal(); });

    document.querySelectorAll('.open-book-safety-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            const pickupSelect = document.getElementById('dashboard-pickup-' + btn.dataset.rideId);
            document.getElementById('modalBookForm').action = btn.dataset.action;
            document.getElementById('modalPickupInput').value = pickupSelect ? pickupSelect.value : '';
            document.getElementById('modalRidePickup').textContent = pickupSelect && pickupSelect.selectedOptions[0]
                ? pickupSelect.selectedOptions[0].textContent
                : 'Origin Point';
            document.getElementById('modalRideRoute').textContent = btn.dataset.route;
            document.getElementById('modalRideTime').textContent = btn.dataset.time;
            document.getElementById('modalRideDriver').textContent = btn.dataset.driver;
            document.getElementById('modalVehiclePlate').textContent = btn.dataset.plate;
            document.getElementById('modalVehicleSummary').textContent = btn.dataset.vehicle;
            document.getElementById('modalRideShare').textContent = btn.dataset.share;

            const badge = document.getElementById('modalDriverVerifiedBadge');
            if (btn.dataset.verified === '1') {
                badge.className = 'badge-emerald';
                badge.innerHTML = '<i class="bi bi-patch-check-fill"></i> Verified BRACU Driver';
            } else {
                badge.className = 'badge-amber';
                badge.textContent = 'Unverified Driver';
            }

            openModal();
        });
    });
})();
</script>
@endpush
