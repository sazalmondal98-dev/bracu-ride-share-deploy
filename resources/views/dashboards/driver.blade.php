@extends('layouts.app')
@section('title', 'Driver Dashboard — Bracu Ride Share')

@section('content')
{{-- Compact Welcome Hero Banner --}}
<div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0B1E3D] via-[#0F2942] to-[#163A63] text-white p-6 sm:p-7 mb-6 shadow-md">
    <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-amber-400/15 blur-3xl pointer-events-none"></div>
    <div class="relative flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div class="space-y-3 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-400/30 text-amber-300 text-xs font-semibold">
                <i class="bi bi-car-front-fill"></i>
                <span>Driver Carpool Studio</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Welcome back, {{ $user->name }}</h1>
            <p class="text-sm sm:text-[15px] text-slate-200 leading-relaxed">
                Post your daily campus commute, share empty seats with trusted BRACU peers, and split fuel &amp; toll expenses transparently.
            </p>
            <div class="flex flex-wrap items-center gap-3 pt-1">
                @if($user->isApprovedDriver())
                    <a href="{{ route('rides.create') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl font-bold text-sm bg-amber-400 hover:bg-amber-300 text-[#0B1E3D] shadow-sm transition">
                        <i class="bi bi-plus-circle-fill"></i>
                        <span>Offer a Ride</span>
                    </a>
                @else
                    <a href="{{ route('profile.edit') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl font-bold text-sm bg-amber-400 hover:bg-amber-300 text-[#0B1E3D] shadow-sm transition">
                        <i class="bi bi-person-gear"></i>
                        <span>Update Profile &amp; Vehicle</span>
                    </a>
                @endif
                <span class="text-xs sm:text-sm text-slate-300 flex items-center gap-2">
                    <span>ID: <code class="text-white">{{ $user->student_id }}</code></span>
                    <span>&bull;</span>
                    <a href="{{ route('users.ratings', $user) }}" class="inline-flex items-center gap-1 text-amber-300 hover:text-amber-200 font-medium">
                        <i class="bi bi-star-fill"></i>
                        <span>{{ $user->ratingCount() > 0 ? number_format($user->averageRating(), 2) : 'New' }}</span>
                    </a>
                </span>
            </div>
        </div>

        {{-- Driver Carpooling & Route-Sharing Illustration --}}
        <div class="hidden md:block w-56 lg:w-64 shrink-0">
            <svg viewBox="0 0 260 140" class="w-full h-auto" role="img" aria-label="Carpooling and seat sharing illustration">
                <rect x="8" y="10" width="244" height="120" rx="18" fill="rgba(255,255,255,0.08)" stroke="rgba(255,255,255,0.16)" stroke-width="1.2"/>
                {{-- Route Line --}}
                <line x1="36" y1="98" x2="224" y2="98" stroke="rgba(255,255,255,0.22)" stroke-width="3" stroke-dasharray="6 5" stroke-linecap="round"/>
                <circle cx="36" cy="98" r="5" fill="#F59E0B"/>
                <circle cx="130" cy="98" r="5" fill="#38BDF8"/>
                <circle cx="224" cy="98" r="5" fill="#10B981"/>
                {{-- Sleek Car --}}
                <g transform="translate(82, 34)">
                    <rect x="0" y="20" width="96" height="24" rx="10" fill="#F59E0B"/>
                    <path d="M18 20 L30 6 H66 L78 20 Z" fill="#FFFFFF"/>
                    <circle cx="24" cy="44" r="8" fill="#0B1E3D" stroke="#FFFFFF" stroke-width="2.5"/>
                    <circle cx="72" cy="44" r="8" fill="#0B1E3D" stroke="#FFFFFF" stroke-width="2.5"/>
                    <line x1="48" y1="9" x2="48" y2="20" stroke="#CBD5E1" stroke-width="2"/>
                </g>
                {{-- Seat-Sharing Pills --}}
                <rect x="26" y="18" width="54" height="18" rx="9" fill="rgba(16,185,129,0.22)" stroke="#10B981" stroke-width="1"/>
                <text x="53" y="30" text-anchor="middle" fill="#D1FAE5" font-size="8.5" font-weight="700" font-family="Plus Jakarta Sans, sans-serif">Seat Split</text>
                <rect x="180" y="18" width="54" height="18" rx="9" fill="rgba(245,158,11,0.22)" stroke="#F59E0B" stroke-width="1"/>
                <text x="207" y="30" text-anchor="middle" fill="#FDE68A" font-size="8.5" font-weight="700" font-family="Plus Jakarta Sans, sans-serif">0% Profit</text>
            </svg>
        </div>
    </div>
</div>

{{-- Quick Secondary Actions --}}
<div class="flex flex-wrap items-center justify-between gap-3 mb-7">
    <span class="text-sm font-semibold text-slate-500 uppercase tracking-wider">Quick Actions</span>
    <div class="flex flex-wrap gap-2.5">
        @if($user->isApprovedDriver())
            <a href="{{ route('buddies.index') }}" class="btn-outline-navy">
                <i class="bi bi-people"></i><span>Buddies &amp; Squads</span>
            </a>
            <a href="{{ route('trust.index') }}" class="btn-outline-navy">
                <i class="bi bi-patch-check text-emerald-600"></i><span>Trust &amp; Loyalty</span>
            </a>
        @else
            <a href="{{ route('safety.index') }}" class="btn-outline-navy">
                <i class="bi bi-shield-check text-emerald-600"></i><span>Safety</span>
            </a>
        @endif
        <a href="{{ route('profile.edit') }}" class="btn-outline-navy">Profile &amp; Vehicle</a>
    </div>
</div>

{{-- Status Banner for Pending / Rejected Drivers --}}
@if($user->driver_status === 'pending')
    <div class="mb-6 p-5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 flex items-start gap-3 shadow-2xs">
        <i class="bi bi-hourglass-split text-xl text-amber-600 mt-0.5"></i>
        <div class="text-[15px]">
            <strong>Application Pending Review:</strong> An administrator is reviewing your driving license (<code>{{ $user->license_number }}</code>) and vehicle details. You can post rides as soon as you are approved.
        </div>
    </div>
@elseif($user->driver_status === 'rejected')
    <div class="mb-6 p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-950 flex items-start gap-3 shadow-2xs">
        <i class="bi bi-x-octagon-fill text-xl text-rose-600 mt-0.5"></i>
        <div class="text-[15px]">
            <strong>Application Rejected:</strong> {{ $user->rejection_reason }}
        </div>
    </div>
@endif

{{-- Stat Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="card-surface p-6 flex flex-col justify-between">
        <div>
            <div class="text-sm font-medium text-slate-500 mb-2">Verification &amp; Trust</div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xl font-bold capitalize {{ $user->isApprovedDriver() ? 'text-emerald-600' : 'text-amber-600' }}">
                    {{ $user->driver_status }}
                </span>
                @if($user->isTrustedVerified())
                    <span class="badge-emerald"><i class="bi bi-patch-check-fill"></i> Verified Trusted</span>
                @endif
            </div>
            <p class="text-sm text-slate-500 mt-1.5">Trust Score: <strong class="text-[#0B1E3D]">{{ number_format($user->trust_score, 1) }}</strong> / 100</p>
        </div>
        <a href="{{ route('trust.index') }}" class="text-sm font-semibold text-[#0B1E3D] hover:text-amber-600 mt-4">View Trust &amp; Badge &rarr;</a>
    </div>

    <div class="card-surface p-6 flex flex-col justify-between">
        <div>
            <div class="text-sm font-medium text-slate-500 mb-2">Active Vehicle &amp; Fuel</div>
            @if($user->vehicle)
                <div class="text-base font-semibold text-[#0B1E3D]">{{ $user->vehicle->summary }}</div>
                <div class="text-sm text-slate-500 mt-1">{{ $user->vehicle->seat_capacity }} seats &bull; {{ $user->vehicle->fuel_efficiency_km_per_unit }} km/unit ({{ strtoupper($user->vehicle->fuel_type) }})</div>
            @else
                <div class="text-sm font-semibold text-rose-600">No vehicle configured</div>
            @endif
        </div>
        <a href="{{ route('profile.edit') }}" class="text-sm font-semibold text-[#0B1E3D] hover:text-amber-600 mt-4">Manage Vehicle &rarr;</a>
    </div>

    <div class="card-surface p-6 flex flex-col justify-between">
        <div>
            <div class="text-sm font-medium text-slate-500 mb-2">Pending Ride Requests</div>
            <div class="text-3xl font-bold text-[#0B1E3D]">{{ $pendingRequestsCount }}</div>
        </div>
        <a href="{{ route('bookings.index') }}" class="text-sm font-semibold text-[#0B1E3D] hover:text-amber-600 mt-4">Review (Squad Priority) &rarr;</a>
    </div>

    <div class="card-surface p-6 flex flex-col justify-between">
        <div>
            <div class="text-sm font-medium text-slate-500 mb-2">Active / Completed Rides</div>
            <div class="text-3xl font-bold text-emerald-600">
                {{ $upcomingRides->count() }}
                <span class="text-base font-medium text-slate-500">/ {{ $completedRidesCount }} done</span>
            </div>
        </div>
        <a href="{{ route('fare-ledger.index') }}" class="text-sm font-semibold text-[#0B1E3D] hover:text-amber-600 mt-4">View Monthly Fare Ledger &rarr;</a>
    </div>
</div>

{{-- Active Posted Rides --}}
<div class="card-surface overflow-hidden">
    <div class="px-6 py-5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70">
        <div class="flex items-center gap-2.5">
            <i class="bi bi-car-front-fill text-amber-500 text-lg"></i>
            <h2 class="section-title">Your Active Posted Rides</h2>
            <span class="badge-navy">{{ $upcomingRides->count() }}</span>
        </div>
        <span class="text-sm text-slate-500">
            <i class="bi bi-bell-fill text-[#0B1E3D] me-1"></i>Editing or cancelling notifies all confirmed riders immediately
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-4">Route &amp; Stops</th>
                    <th class="px-6 py-4">Departure</th>
                    <th class="px-6 py-4">Vehicle</th>
                    <th class="px-6 py-4">Distance &amp; Cost</th>
                    <th class="px-6 py-4">Seats Left</th>
                    <th class="px-6 py-4">Manage</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 text-[15px]">
                @forelse($upcomingRides as $ride)
                    @php $confirmedRiders = $ride->bookings->where('status', 'confirmed')->count(); @endphp
                    <tr class="hover:bg-slate-50/70 align-top">
                        <td class="px-6 py-5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-[#0B1E3D]">{{ $ride->originPoint->name ?? 'Origin' }} &rarr; {{ $ride->destinationPoint->name ?? 'BRACU' }}</span>
                                @if($ride->isConfirmed())
                                    <span class="badge-emerald"><i class="bi bi-check-circle-fill"></i> Confirmed</span>
                                @endif
                            </div>
                            @if($ride->stops->count() > 1)
                                <div class="text-xs text-slate-500 mt-1">Stops: {{ $ride->stops->map(fn ($s) => $s->pickupPoint->name)->implode(' → ') }}</div>
                            @endif
                            @if($confirmedRiders > 0)
                                <div class="text-xs font-medium text-emerald-700 mt-1">{{ $confirmedRiders }} confirmed rider(s)</div>
                            @endif
                        </td>
                        <td class="px-6 py-5 whitespace-nowrap text-slate-700">{{ $ride->departure_time->format('d M Y, h:i A') }}</td>
                        <td class="px-6 py-5 text-sm text-slate-600">{{ $ride->vehicle_summary }}</td>
                        <td class="px-6 py-5">
                            <div class="font-medium text-slate-900">{{ $ride->distance_km }} km &bull; <strong>৳{{ number_format($ride->total_non_profit_cost, 2) }}</strong></div>
                            <div class="text-xs text-slate-500">Fuel: ৳{{ number_format($ride->estimated_fuel_cost, 2) }} + Toll: ৳{{ number_format($ride->toll_cost, 2) }}</div>
                            <div class="text-xs text-slate-600 mt-0.5">{{ $ride->fare_method === 'driver_price' ? 'Driver price: ৳' . number_format($ride->price_per_seat, 2) . '/seat' : 'Equal split' }}</div>
                        </td>
                        <td class="px-6 py-5">
                            <span class="badge-navy">{{ $ride->available_seats }} / {{ $ride->total_seats }}</span>
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex flex-wrap gap-2 mb-2">
                                <a href="{{ route('rides.edit', $ride) }}" class="btn-sm-outline">
                                    <i class="bi bi-pencil-square"></i><span>Edit</span>
                                </a>
                                @if(!$ride->isConfirmed())
                                    <form method="POST" action="{{ route('rides.confirm', $ride) }}"
                                          onsubmit="return confirm('Confirm this ride? Once confirmed, you cannot cancel it and you can end the ride when it finishes.')">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 min-h-[38px] px-3 py-1.5 text-sm font-semibold text-[#0B1E3D] bg-amber-400 hover:bg-amber-500 rounded-lg cursor-pointer whitespace-nowrap">
                                            <i class="bi bi-check2-circle"></i><span>Confirm Ride</span>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('rides.cancel', $ride) }}"
                                          onsubmit="return confirm('Cancel this ride and immediately notify all confirmed riders?')">
                                        @csrf
                                        <input type="hidden" name="cancellation_reason" value="Driver cancelled upcoming ride.">
                                        <button type="submit" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 text-sm font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg cursor-pointer whitespace-nowrap">Cancel ride</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('rides.complete', $ride) }}" onsubmit="return confirm('Confirm end of this ride and open rating?')">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center justify-center min-h-[38px] px-3 py-1.5 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg cursor-pointer whitespace-nowrap">End Ride</button>
                                    </form>
                                @endif
                            </div>
                            <details class="mt-1">
                                <summary class="text-xs font-semibold text-[#0B1E3D] hover:text-amber-600 cursor-pointer">Quick inline edit</summary>
                                <form method="POST" action="{{ route('rides.update', $ride) }}" class="mt-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5 ride-edit-form min-w-[250px]" data-origin-id="{{ $ride->origin_point_id }}" data-destination-id="{{ $ride->destination_point_id }}">
                                    @csrf @method('PATCH')
                                    <label class="block text-xs font-medium text-slate-600">Departure
                                        <input type="datetime-local" name="departure_time" value="{{ $ride->departure_time->format('Y-m-d\TH:i') }}" class="form-input-base min-h-[36px] py-1 text-sm mt-1" required>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-600">Toll (BDT)
                                        <input type="number" name="toll_cost" min="0" max="2000" step="0.01" value="{{ $ride->toll_cost }}" class="form-input-base min-h-[36px] py-1 text-sm mt-1" required>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-600">Fare method
                                        <select name="fare_method" class="form-select-base min-h-[36px] py-1 text-sm mt-1" required>
                                            <option value="equal_split" @selected($ride->fare_method === 'equal_split')>Equal split</option>
                                            <option value="driver_price" @selected($ride->fare_method === 'driver_price')>Driver price per seat</option>
                                        </select>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-600">Price per seat (BDT)
                                        <input type="number" name="price_per_seat" min="0.01" max="100000" step="0.01" value="{{ $ride->price_per_seat }}" class="form-input-base min-h-[36px] py-1 text-sm mt-1">
                                    </label>
                                    @foreach($ride->stops->skip(1) as $stop)
                                        <label class="block text-xs font-medium text-slate-600">Pickup stop {{ $loop->iteration }}
                                            <select name="stop_point_ids[]" class="form-select-base min-h-[36px] py-1 text-sm mt-1">
                                                <option value="">Remove stop</option>
                                                @foreach($pickupPoints as $point)
                                                    @if($point->id !== $ride->origin_point_id)
                                                        <option value="{{ $point->id }}" @selected($stop->pickup_point_id === $point->id)>{{ $point->display_label }}</option>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </label>
                                    @endforeach
                                    <button class="btn-sm-navy w-full">Save ride</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-slate-500">No active rides posted yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.ride-edit-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const originId = form.dataset.originId;
        const destinationId = form.dataset.destinationId;
        const seen = new Set();
        const stopInputs = [...form.querySelectorAll('[name="stop_point_ids[]"]')];
        let invalidInput = null;

        stopInputs.forEach((input) => {
            input.setCustomValidity('');
            if (!input.value) return;
            if (input.value === originId || input.value === destinationId) {
                input.setCustomValidity('Origin and campus gate cannot be intermediate pickup stops.');
                invalidInput ??= input;
            } else if (seen.has(input.value)) {
                input.setCustomValidity('Choose each pickup point only once.');
                invalidInput ??= input;
            }
            seen.add(input.value);
        });

        if (invalidInput) {
            event.preventDefault();
            invalidInput.reportValidity();
        }
    });
});
</script>
@endpush
