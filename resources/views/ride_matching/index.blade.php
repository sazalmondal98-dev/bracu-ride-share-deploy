@extends('layouts.app')
@section('title', 'Smart Ride Matching & Ranking — Bracu Ride Share')

@section('content')
<div class="flex flex-wrap items-center gap-2 mb-5 pb-3 border-b border-slate-200">
    <a href="{{ route('ride-search.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-search text-slate-400 me-1.5"></i>Search Rides
    </a>
    <a href="{{ route('ride-matching.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#0B1E3D] text-white shadow-2xs">
        <i class="bi bi-stars text-amber-400 me-1.5"></i>Smart Match (Ranked)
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
            <i class="bi bi-stars text-amber-500"></i>
            <span>Smart Ride Matching &amp; Ranking</span>
        </h1>
        <p class="text-[15px] text-slate-600 mt-1">Scores and ranks rides using Pickup, Nearby Areas, Time, Rating, and Remaining Seats.</p>
    </div>
    @isset($matches)
        <span class="badge-emerald text-sm px-3.5 py-1.5 self-start sm:self-center">{{ $matches->count() }} Ranked {{ Str::plural('Match', $matches->count()) }}</span>
    @endisset
</div>

{{-- Match Preferences Bar --}}
<div class="card-surface p-6 mb-8 shadow-md">
    <h2 class="section-title flex items-center gap-2 mb-4">
        <i class="bi bi-sliders text-amber-500"></i>
        <span>Match Preferences</span>
    </h2>
    <form id="rideMatchWebForm" action="{{ route('ride-matching.match') }}" method="POST" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
            <div class="lg:col-span-4">
                <label class="form-label-base">Pickup Point</label>
                <input type="text" name="pickup_point" class="form-input-base @error('pickup_point') border-rose-400 @enderror"
                       value="{{ old('pickup_point', $criteria['pickup_point'] ?? 'Mirpur-10') }}" required>
                @error('pickup_point')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="lg:col-span-4">
                <label class="form-label-base">Destination</label>
                <input type="text" name="destination" class="form-input-base @error('destination') border-rose-400 @enderror"
                       value="{{ old('destination', $criteria['destination'] ?? 'BRACU Merul Badda') }}" required>
                @error('destination')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="lg:col-span-2">
                <label class="form-label-base">Date</label>
                <input type="date" name="date" class="form-input-base @error('date') border-rose-400 @enderror"
                       value="{{ old('date', $criteria['date'] ?? $defaultDate) }}" required>
            </div>
            <div class="lg:col-span-2">
                <label class="form-label-base">Preferred Time</label>
                <input type="time" name="time" class="form-input-base @error('time') border-rose-400 @enderror"
                       value="{{ old('time', $criteria['time'] ?? '08:30') }}" required>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
            <div class="sm:col-span-6">
                <label class="form-label-base">Nearby Areas (comma-separated)</label>
                <input type="text" id="nearby_areas_text" class="form-input-base"
                       value="{{ implode(', ', old('nearby_areas', $criteria['nearby_areas'] ?? ['Kazipara', 'Shewrapara'])) }}"
                       placeholder="e.g. Kazipara, Shewrapara">
                <div id="nearbyAreasInputs"></div>
            </div>
            <div class="sm:col-span-3">
                <label class="form-label-base">Seats Needed</label>
                <input type="number" name="seats_needed" min="1" max="6" class="form-input-base"
                       value="{{ old('seats_needed', $criteria['seats_needed'] ?? 1) }}">
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="btn-emerald w-full">
                    <i class="bi bi-magic"></i><span>Run Smart Match</span>
                </button>
            </div>
        </div>
    </form>
</div>

{{-- Ranked Match Results --}}
@isset($matches)
<div class="mb-8">
    <div class="flex items-center justify-between gap-3 mb-5">
        <h2 class="section-title flex items-center gap-2">
            <i class="bi bi-trophy-fill text-amber-500"></i>
            <span>Ranked Match Results</span>
        </h2>
        @isset($log)
            <span class="badge-navy">Match Log #{{ $log->id }}</span>
        @endisset
    </div>

    @if($matches->isEmpty())
        <div class="card-surface p-10 text-center">
            <img src="{{ asset('images/theme/empty-rides.svg') }}" alt="No matched rides" class="w-40 h-auto mx-auto mb-4">
            <h3 class="text-lg font-semibold text-[#0B1E3D]">No upcoming rides matched this date and destination.</h3>
            <p class="text-[15px] text-slate-500 mt-1">Try another departure date or nearby area.</p>
        </div>
    @else
        <div class="space-y-5">
            @foreach($matches as $index => $item)
                @php
                    $ride = $item['ride'];
                    $b = $item['score_breakdown'];
                @endphp
                <div class="card-surface p-6 {{ $index === 0 ? 'ring-2 ring-emerald-500/80 bg-emerald-50/20' : '' }}">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 mb-5">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                @if($index === 0)
                                    <span class="badge-emerald"><i class="bi bi-award-fill"></i> Best Match (#1)</span>
                                @else
                                    <span class="badge-slate">Rank #{{ $index + 1 }}</span>
                                @endif
                                @if($ride->driver_verified)
                                    <span class="badge-emerald"><i class="bi bi-patch-check-fill"></i> Verified Driver</span>
                                @endif
                            </div>
                            <h3 class="text-lg font-bold text-[#0B1E3D]">
                                {{ $ride->driver_name }} &mdash; {{ $ride->pickup_point }} &rarr; {{ $ride->destination }}
                            </h3>
                            <div class="text-sm text-slate-600 mt-1 flex flex-wrap items-center gap-2">
                                <span>Plate: <code>{{ $ride->vehicle_plate }}</code></span>
                                <span>&bull;</span>
                                <span>{{ $ride->departure_time->format('d M Y, h:i A') }}</span>
                                <span>&bull;</span>
                                <strong class="text-emerald-700">৳{{ number_format($ride->price_per_seat, 2) }}/seat</strong>
                                <span>&bull;</span>
                                <span>Seats Left: <strong>{{ $ride->available_seats }}</strong></span>
                                <span>&bull;</span>
                                <span><i class="bi bi-star-fill text-amber-400"></i> {{ number_format($ride->driver_rating, 2) }}</span>
                            </div>
                            @if($ride->stops->isNotEmpty())
                                <div class="text-sm text-slate-500 mt-1.5">
                                    Ordered pickup stops: {{ $ride->stops->pluck('pickupPoint.name')->filter()->join(' → ') }}
                                </div>
                            @endif
                        </div>

                        <div class="flex md:flex-col items-center md:items-end justify-between gap-2 shrink-0">
                            <div class="md:text-right">
                                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Match Score</div>
                                <div class="text-3xl font-extrabold text-emerald-600">
                                    {{ $item['match_score'] }} <span class="text-base font-medium text-slate-400">/ 100</span>
                                </div>
                            </div>
                            <a href="{{ route('rides.index') }}" class="btn-sm-navy">Request Ride &rarr;</a>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-sm">
                        <div class="p-3 rounded-xl bg-white border border-slate-200">
                            <div class="text-xs text-slate-500">Pickup Stop</div>
                            <div class="font-bold text-[#0B1E3D] mt-0.5">{{ $b['pickup_stop_match'] }} / 35</div>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200">
                            <div class="text-xs text-slate-500">Nearby Area</div>
                            <div class="font-bold text-[#0B1E3D] mt-0.5">{{ $b['nearby_area_match'] }} / 20</div>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200">
                            <div class="text-xs text-slate-500">Time Diff</div>
                            <div class="font-bold text-[#0B1E3D] mt-0.5">{{ $b['time_difference'] }} / 20</div>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200">
                            <div class="text-xs text-slate-500">Driver Rating</div>
                            <div class="font-bold text-[#0B1E3D] mt-0.5">{{ $b['driver_rating'] }} / 15</div>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200 col-span-2 sm:col-span-1">
                            <div class="text-xs text-slate-500">Seats Left</div>
                            <div class="font-bold text-[#0B1E3D] mt-0.5">{{ $b['seats_remaining'] }} / 10</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endisset

{{-- Recent Match Logs --}}
<div class="card-surface overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2">
        <i class="bi bi-clock-history text-[#0B1E3D]"></i>
        <h2 class="section-title">Recent Match Logs</h2>
    </div>
    @if($history->isEmpty())
        <p class="p-6 text-[15px] text-slate-500">No match logs yet. Run a match above to see the ranking history.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[15px]">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="px-6 py-3.5">#</th>
                        <th class="px-6 py-3.5">Route</th>
                        <th class="px-6 py-3.5">Date &amp; Time</th>
                        <th class="px-6 py-3.5">Results</th>
                        <th class="px-6 py-3.5">Top Score</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($history as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 text-slate-500">#{{ $item->id }}</td>
                            <td class="px-6 py-3.5 font-medium text-[#0B1E3D]">{{ $item->pickup_point }} &rarr; {{ $item->destination }}</td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $item->preferred_date }} at {{ substr($item->preferred_time, 0, 5) }}</td>
                            <td class="px-6 py-3.5">{{ $item->results_count }}</td>
                            <td class="px-6 py-3.5 font-bold text-emerald-600">{{ $item->top_score !== null ? $item->top_score . ' / 100' : 'N/A' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@push('scripts')
<script>
document.getElementById('rideMatchWebForm')?.addEventListener('submit', function () {
    const container = document.getElementById('nearbyAreasInputs');
    container.innerHTML = '';
    const raw = document.getElementById('nearby_areas_text').value || '';
    raw.split(',').map(s => s.trim()).filter(Boolean).forEach(area => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'nearby_areas[]';
        input.value = area;
        container.appendChild(input);
    });
});
</script>
@endpush
@endsection
