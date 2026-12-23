@extends('layouts.app')
@section('title', 'Available Rides — Bracu Ride Share')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="page-title">Available Campus Rides</h1>
        <p class="text-[15px] text-slate-600 mt-1">Every ride shows the driver's verified status and vehicle plate before booking. Trusted Buddy &amp; Squad rides appear first.</p>
    </div>
    @if($user->same_gender_only)
        <span class="badge-navy text-sm px-3.5 py-1.5 self-start sm:self-center">
            <i class="bi bi-gender-ambiguous"></i> Same-Gender-Only Filter Active
        </span>
    @endif
</div>

{{-- Filter Bar --}}
<form method="GET" class="card-surface p-6 mb-8 shadow-sm">
    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
        <div class="md:col-span-4">
            <label class="form-label-base">Pickup Point</label>
            <select name="origin_point_id" class="form-select-base">
                <option value="">All Pickup Points</option>
                @foreach($pickupPoints as $p)
                    <option value="{{ $p->id }}" @selected(request('origin_point_id') == $p->id)>{{ $p->display_label }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-4">
            <label class="form-label-base">Destination</label>
            <select name="destination_point_id" class="form-select-base">
                <option value="">All Destinations</option>
                @foreach($pickupPoints as $p)
                    <option value="{{ $p->id }}" @selected(request('destination_point_id') == $p->id)>{{ $p->display_label }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-4 flex gap-2.5">
            <button class="btn-navy flex-1">Filter Rides</button>
            <a href="{{ route('rides.index') }}" class="btn-outline-navy">Reset</a>
        </div>
    </div>
</form>

{{-- Ride Cards --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @forelse($rides as $ride)
        @php $isTrustedDriver = in_array($ride->driver_id, $trustedPeerIds ?? [], true); @endphp
        <div class="card-surface-hover p-6 flex flex-col justify-between {{ $isTrustedDriver ? 'ring-2 ring-amber-400/70' : '' }}">
            <div>
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold text-[#0B1E3D]">{{ $ride->originPoint->name }} &rarr; {{ $ride->destinationPoint->name }}</h2>
                            @if($isTrustedDriver)
                                <span class="badge-navy"><i class="bi bi-people-fill"></i> Squad / Buddy</span>
                            @endif
                        </div>
                        <div class="text-sm text-slate-500 mt-1 flex flex-wrap items-center gap-2">
                            <span><i class="bi bi-calendar-event text-amber-500 me-1"></i>{{ $ride->departure_time->format('d M Y, h:i A') }}</span>
                            @if($ride->same_gender_only)
                                <span class="badge-amber">Same-Gender Only</span>
                            @endif
                        </div>
                    </div>
                    <span class="badge-emerald shrink-0">{{ $ride->distance_km }} km</span>
                </div>

                @if($ride->stops->isNotEmpty())
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 mb-4 text-sm">
                        <div class="font-semibold text-[#0B1E3D] mb-1">Ordered pickup stops:</div>
                        <ol class="list-decimal pl-5 space-y-0.5 text-slate-600">
                            @foreach($ride->stops as $stop)
                                <li>{{ $stop->pickupPoint->display_label }}</li>
                            @endforeach
                        </ol>
                    </div>
                @endif

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2 mb-4 text-[15px]">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-slate-500">Driver:</span>
                        <a href="{{ route('users.ratings', $ride->driver) }}" class="font-semibold text-[#0B1E3D] hover:text-amber-600">{{ $ride->driver->name }}</a>
                        @php $dAvg = $ride->driver->averageRating(); $dCount = $ride->driver->ratingCount(); @endphp
                        <span class="badge-slate">
                            <i class="bi bi-star-fill text-amber-400"></i>
                            {{ $dCount > 0 ? number_format($dAvg, 2) . " ({$dCount})" : 'New' }}
                        </span>
                        @if($ride->driver_verified || $ride->driver->isTrustedVerified())
                            <span class="badge-emerald"><i class="bi bi-patch-check-fill"></i> Verified ({{ number_format($ride->driver->trust_score, 0) }})</span>
                        @else
                            <span class="badge-slate">Trust {{ number_format($ride->driver->trust_score, 0) }}</span>
                        @endif
                    </div>
                    <div class="text-sm">
                        @if($user->canViewContactOf($ride->driver))
                            <span class="text-emerald-700 font-medium"><i class="bi bi-telephone-fill me-1"></i>{{ $ride->driver->phone }}</span>
                        @else
                            <span class="text-slate-500"><i class="bi bi-lock-fill me-1"></i>Contact private until booked</span>
                        @endif
                    </div>
                    <div class="text-sm text-slate-700">
                        <span class="text-slate-500">Vehicle Plate:</span>
                        <code>{{ $ride->vehicle_plate }}</code>
                        <span class="text-slate-500">({{ $ride->vehicle_summary }})</span>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200/80 mb-5 text-sm">
                    @if($ride->fare_method === 'driver_price')
                        Driver-defined price per seat: <strong class="text-emerald-700 text-base">৳{{ number_format($ride->price_per_seat, 2) }}</strong>
                    @else
                        <div class="text-slate-600">
                            Equal split: Fuel <strong>৳{{ number_format($ride->estimated_fuel_cost, 2) }}</strong> + toll <strong>৳{{ number_format($ride->toll_cost, 2) }}</strong> = <strong>৳{{ number_format($ride->total_non_profit_cost, 2) }}</strong>
                        </div>
                        <div class="mt-0.5 text-slate-700">
                            Estimated share if you join: <strong class="text-emerald-700 text-base">৳{{ number_format($ride->currentPerSeatCost(1), 2) }}</strong>
                        </div>
                    @endif
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <span class="badge-navy self-start sm:self-center">{{ $ride->available_seats }} / {{ $ride->total_seats }} seats open</span>
                @if($user->isRider())
                    <form method="POST" action="{{ route('rides.book', $ride) }}" class="flex-1 space-y-2.5 sm:max-w-xs">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-slate-500 mb-1" for="pickup-{{ $ride->id }}">Pickup point</label>
                            <select class="form-select-base min-h-[40px] py-1.5 text-sm" name="pickup_point_id" id="pickup-{{ $ride->id }}" required>
                                @forelse($ride->stops as $stop)
                                    <option value="{{ $stop->pickup_point_id }}">{{ $stop->pickupPoint->display_label }}</option>
                                @empty
                                    <option value="{{ $ride->origin_point_id }}">{{ $ride->originPoint->display_label }}</option>
                                @endforelse
                            </select>
                        </div>
                        @if($user->isLoyalClient() || $user->loyalty_cashback_balance > 0)
                            <select class="form-select-base min-h-[40px] py-1.5 text-sm" name="loyalty_benefit" id="loyalty-{{ $ride->id }}" aria-label="Loyalty benefit">
                                <option value="auto">Loyalty: Auto ({{ ucfirst($user->loyalty_preference) }})</option>
                                @if($user->isLoyalClient())
                                    <option value="discount">Apply {{ config('trust.loyalty.discount_rate') * 100 }}% Loyal Discount</option>
                                    <option value="cashback">Earn {{ config('trust.loyalty.cashback_rate') * 100 }}% Cashback</option>
                                @endif
                                @if($user->loyalty_cashback_balance > 0)
                                    <option value="cashback_redeem">Redeem Cashback (৳{{ number_format($user->loyalty_cashback_balance, 2) }})</option>
                                @endif
                            </select>
                        @endif
                        <button type="button"
                                class="btn-navy w-full min-h-[40px] py-2 text-sm open-book-safety-modal"
                                data-ride-id="{{ $ride->id }}"
                                data-action="{{ route('rides.book', $ride) }}"
                                data-route="{{ $ride->originPoint->name }} → {{ $ride->destinationPoint->name }}"
                                data-time="{{ $ride->departure_time->format('d M Y, h:i A') }}"
                                data-driver="{{ $ride->driver->name }}"
                                data-verified="{{ ($ride->driver_verified || $ride->driver->isTrustedVerified()) ? '1' : '0' }}"
                                data-plate="{{ $ride->vehicle_plate }}"
                                data-vehicle="{{ $ride->vehicle_summary }}"
                                data-share="৳{{ number_format($ride->currentPerSeatCost(1), 2) }}">
                            Review &amp; Request Seat
                        </button>
                    </form>
                @elseif($user->id === $ride->driver_id && in_array($ride->status, ['open', 'full'], true))
                    @if(!$ride->isConfirmed())
                        <form method="POST" action="{{ route('rides.confirm', $ride) }}" onsubmit="return confirm('Confirm this ride? Once confirmed, you cannot cancel it and you can end the ride when it finishes.')">
                            @csrf
                            <button type="submit" class="btn-amber min-h-[40px] py-2 text-sm">
                                <i class="bi bi-check2-circle"></i><span>Confirm Ride</span>
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('rides.complete', $ride) }}" onsubmit="return confirm('Confirm end of this ride and open rating?')">
                            @csrf
                            <button type="submit" class="btn-emerald min-h-[40px] py-2 text-sm">
                                <i class="bi bi-check-circle"></i><span>End Ride</span>
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    @empty
        <div class="lg:col-span-2 card-surface p-12 text-center">
            <img src="{{ asset('images/theme/empty-rides.svg') }}" alt="No open rides" class="w-44 h-auto mx-auto mb-4">
            <h3 class="text-lg font-semibold text-[#0B1E3D]">No open rides match your criteria.</h3>
            <p class="text-[15px] text-slate-500 mt-1">Try resetting your pickup or destination filters.</p>
        </div>
    @endforelse
</div>

{{-- Module 3 Feature 4: Pre-Booking Safety Verification Modal --}}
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
                <input type="hidden" name="loyalty_benefit" id="modalLoyaltyInput" value="auto">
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
            const rideId = btn.dataset.rideId;
            const pickupSelect = document.getElementById('pickup-' + rideId);
            const loyaltySelect = document.getElementById('loyalty-' + rideId);

            document.getElementById('modalBookForm').action = btn.dataset.action;
            document.getElementById('modalPickupInput').value = pickupSelect ? pickupSelect.value : '';
            document.getElementById('modalLoyaltyInput').value = loyaltySelect ? loyaltySelect.value : 'auto';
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
