@extends('layouts.app')
@section('title', 'Ride Search & Filter — Bracu Ride Share')

@section('content')
<div class="flex flex-wrap items-center gap-2 mb-5 pb-3 border-b border-slate-200">
    <a href="{{ route('ride-search.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#0B1E3D] text-white shadow-2xs">
        <i class="bi bi-search text-amber-400 me-1.5"></i>Search Rides
    </a>
    <a href="{{ route('ride-matching.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-stars text-amber-500 me-1.5"></i>Smart Match (Ranked)
    </a>
    <a href="{{ route('favorite-routes.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-bookmark-star-fill text-amber-500 me-1.5"></i>Favorite Routes
    </a>
    <a href="{{ route('rides.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-car-front-fill text-slate-400 me-1.5"></i>Browse All Rides
    </a>
</div>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="page-title flex items-center gap-2.5">
            <i class="bi bi-search text-amber-500"></i>
            <span>Ride Search &amp; Filter</span>
        </h1>
        <p class="text-[15px] text-slate-600 mt-1">Matches approved non-GPS campus pickup points, route stops, and 0% profit cost-split rides.</p>
    </div>
    <span class="badge-navy text-sm px-3.5 py-1.5 self-start sm:self-center">{{ $rides->count() }} {{ Str::plural('Ride', $rides->count()) }} Found</span>
</div>

{{-- Prominent Elevated Horizontal Search Bar --}}
<div class="card-surface p-6 mb-8 shadow-md border-slate-200">
    <form action="{{ route('ride-search.index') }}" method="GET" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
            <div class="lg:col-span-3">
                <label class="form-label-base">From (Pickup Point / Area)</label>
                <input type="text" name="pickup_point" class="form-input-base"
                       placeholder="e.g. Mirpur-10" value="{{ old('pickup_point', $filters['pickup_point'] ?? '') }}">
            </div>
            <div class="lg:col-span-3">
                <label class="form-label-base">To (Destination)</label>
                <input type="text" name="destination" class="form-input-base"
                       placeholder="e.g. BRACU" value="{{ old('destination', $filters['destination'] ?? '') }}">
            </div>
            <div class="lg:col-span-2">
                <label class="form-label-base">Date</label>
                <input type="date" name="date" class="form-input-base"
                       value="{{ old('date', $filters['date'] ?? '') }}">
            </div>
            <div class="lg:col-span-2">
                <label class="form-label-base">Time (&plusmn;2h)</label>
                <input type="time" name="time" class="form-input-base"
                       value="{{ old('time', $filters['time'] ?? '') }}">
            </div>
            <div class="lg:col-span-2">
                <label class="form-label-base">Seats</label>
                <input type="number" name="min_seats" min="1" max="8" class="form-input-base"
                       placeholder="e.g. 1" value="{{ old('min_seats', $filters['min_seats'] ?? '') }}">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end pt-3 border-t border-slate-100">
            <div class="lg:col-span-3">
                <label class="form-label-base">Max Price (৳)</label>
                <input type="number" name="max_price" min="0" class="form-input-base"
                       placeholder="e.g. 150" value="{{ old('max_price', $filters['max_price'] ?? '') }}">
            </div>
            <div class="lg:col-span-3">
                <label class="form-label-base">Min Driver Rating</label>
                <input type="number" name="min_rating" step="0.1" min="0" max="5" class="form-input-base"
                       placeholder="e.g. 4.5" value="{{ old('min_rating', $filters['min_rating'] ?? '') }}">
            </div>
            <div class="lg:col-span-3">
                <label class="form-label-base">Gender Preference</label>
                <select name="gender_preference" class="form-select-base">
                    <option value="any" @selected(old('gender_preference', $filters['gender_preference'] ?? 'any') === 'any')>Any</option>
                    <option value="male" @selected(old('gender_preference', $filters['gender_preference'] ?? '') === 'male')>Male</option>
                    <option value="female" @selected(old('gender_preference', $filters['gender_preference'] ?? '') === 'female')>Female</option>
                </select>
            </div>
            <div class="lg:col-span-3 flex gap-2.5">
                <button type="submit" class="btn-navy flex-1">
                    <i class="bi bi-search"></i><span>Search</span>
                </button>
                <a href="{{ route('ride-search.index') }}" class="btn-outline-navy">Reset</a>
            </div>
        </div>
    </form>
</div>

{{-- Results Section --}}
<div class="flex items-center justify-between gap-3 mb-5">
    <h2 class="section-title flex items-center gap-2">
        <i class="bi bi-car-front-fill text-amber-500"></i>
        <span>{{ $hasFilters ? 'Matching Rides' : 'All Upcoming Available Rides' }}</span>
    </h2>
    <span class="badge-slate">{{ $rides->count() }} {{ Str::plural('Record', $rides->count()) }}</span>
</div>

@if($rides->isEmpty())
    <div class="card-surface p-12 text-center">
        <img src="{{ asset('images/theme/empty-rides.svg') }}" alt="No matching rides" class="w-44 h-auto mx-auto mb-4">
        <h3 class="text-lg font-semibold text-[#0B1E3D]">No future rides with available seats matched your search.</h3>
        <p class="text-[15px] text-slate-500 mt-1">Try widening your filters or resetting the search.</p>
    </div>
@else
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach($rides as $ride)
            <div class="card-surface-hover p-6 flex flex-col justify-between">
                <div>
                    {{-- Header: Driver & Price --}}
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-full bg-[#0B1E3D] text-amber-300 font-bold text-base flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($ride->driver_name ?? 'D', 0, 1)) }}
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-[#0B1E3D] text-base">{{ $ride->driver_name }}</span>
                                    @if($ride->driver_verified)
                                        <span class="badge-emerald"><i class="bi bi-patch-check-fill"></i> Verified</span>
                                    @endif
                                </div>
                                <div class="text-sm text-slate-500 flex flex-wrap items-center gap-2 mt-0.5">
                                    <span class="inline-flex items-center gap-1 font-medium text-slate-700">
                                        <i class="bi bi-star-fill text-amber-400"></i>{{ number_format($ride->driver_rating, 2) }}
                                    </span>
                                    <span>&bull;</span>
                                    <span>{{ $ride->vehicle_info }}</span>
                                    <span>&bull;</span>
                                    <code>{{ $ride->vehicle_plate }}</code>
                                </div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-xl font-extrabold text-emerald-700">৳{{ number_format($ride->price_per_seat, 2) }}</div>
                            <div class="text-xs text-slate-500">per seat</div>
                        </div>
                    </div>

                    {{-- Visual Route Timeline --}}
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="flex flex-col items-center">
                                <span class="w-3 h-3 rounded-full bg-amber-500 ring-4 ring-amber-100"></span>
                                <span class="w-0.5 h-6 bg-slate-300 my-1"></span>
                                <span class="w-3 h-3 rounded-full bg-[#0B1E3D] ring-4 ring-[#0B1E3D]/10"></span>
                            </div>
                            <div class="flex-1 space-y-3">
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pickup</div>
                                    <div class="font-semibold text-[#0B1E3D] text-[15px]">{{ $ride->pickup_point }}</div>
                                </div>
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Drop-off</div>
                                    <div class="font-semibold text-[#0B1E3D] text-[15px]">{{ $ride->destination }}</div>
                                </div>
                            </div>
                        </div>
                        @if($ride->stops->isNotEmpty())
                            <div class="mt-3 pt-3 border-t border-slate-200 text-xs text-slate-600">
                                <strong>Ordered Pickup Stops:</strong> {{ $ride->stops->pluck('pickupPoint.name')->filter()->join(' → ') }}
                            </div>
                        @endif
                    </div>

                    {{-- Badges & Meta --}}
                    <div class="flex flex-wrap gap-2 mb-4">
                        <span class="badge-slate"><i class="bi bi-calendar-event text-[#0B1E3D]"></i> {{ $ride->departure_time->format('d M Y, h:i A') }}</span>
                        <span class="badge-navy"><i class="bi bi-person-check"></i> {{ $ride->available_seats }}/{{ $ride->total_seats }} seats left</span>
                        <span class="badge-slate"><i class="bi bi-gender-ambiguous"></i> {{ ucfirst($ride->gender_preference) }}</span>
                    </div>

                    <div class="text-sm text-slate-500 mb-5">
                        <strong>Nearby Areas:</strong> {{ !empty($ride->nearby_areas) ? implode(', ', $ride->nearby_areas) : 'None listed' }}
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 flex items-center justify-end">
                    <a href="{{ route('rides.index') }}" class="btn-navy w-full sm:w-auto">
                        <span>Request Ride</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
