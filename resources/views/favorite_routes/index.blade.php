@extends('layouts.app')
@section('title', 'Favorite Routes & Quick Booking — Bracu Ride Share')

@section('content')
<div class="flex flex-wrap items-center gap-2 mb-5 pb-3 border-b border-slate-200">
    <a href="{{ route('ride-search.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-search text-slate-400 me-1.5"></i>Search Rides
    </a>
    <a href="{{ route('ride-matching.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-stars text-amber-500 me-1.5"></i>Smart Match (Ranked)
    </a>
    <a href="{{ route('favorite-routes.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#0B1E3D] text-white shadow-2xs">
        <i class="bi bi-bookmark-star-fill text-amber-400 me-1.5"></i>Favorite Routes
    </a>
    <a href="{{ route('rides.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-car-front-fill text-slate-400 me-1.5"></i>Browse All Rides
    </a>
</div>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="page-title flex items-center gap-2.5">
            <i class="bi bi-bookmark-star-fill text-amber-500"></i>
            <span>Favorite Routes &amp; Quick Booking</span>
        </h1>
        <p class="text-[15px] text-slate-600 mt-1">Save frequent BRACU commute routes, search in one click, and book fast.</p>
    </div>
    <span class="badge-navy text-sm px-3.5 py-1.5 self-start sm:self-center">{{ $routes->count() }} {{ Str::plural('Route', $routes->count()) }}</span>
</div>

{{-- Add Favorite Route Card --}}
<div class="card-surface p-6 sm:p-7 mb-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <div>
            <h2 class="section-title flex items-center gap-2">
                <i class="bi bi-plus-circle-fill text-amber-500"></i>
                <span>Add Favorite Route</span>
            </h2>
            <p class="text-sm text-slate-500 mt-0.5">Save a pickup point and destination to BRACU Gate for one-click searching.</p>
        </div>
        <img src="{{ asset('images/theme/route-preview.svg') }}" alt="Route Preview" class="w-44 h-auto rounded-xl hidden sm:block">
    </div>

    <form action="{{ route('favorite-routes.store') }}" method="POST" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="form-label-base">Route Label</label>
                <input type="text" name="label" class="form-input-base @error('label') border-rose-400 @enderror"
                       placeholder="e.g. Morning Class Route" value="{{ old('label') }}" required>
                @error('label')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label-base">Pickup Point</label>
                <input type="text" name="pickup_point" class="form-input-base @error('pickup_point') border-rose-400 @enderror"
                       placeholder="e.g. Mirpur-10" value="{{ old('pickup_point') }}" required>
                @error('pickup_point')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label-base">Destination</label>
                <input type="text" name="destination" class="form-input-base @error('destination') border-rose-400 @enderror"
                       placeholder="e.g. BRACU Merul Badda" value="{{ old('destination', 'BRACU Merul Badda') }}" required>
                @error('destination')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label-base">Preferred Time</label>
                <input type="time" name="preferred_time" class="form-input-base"
                       value="{{ old('preferred_time', '08:30') }}">
            </div>
            <div>
                <label class="form-label-base">Gender Preference</label>
                <select name="preferred_gender" class="form-select-base">
                    <option value="any" @selected(old('preferred_gender', 'any') === 'any')>Any</option>
                    <option value="male" @selected(old('preferred_gender') === 'male')>Male</option>
                    <option value="female" @selected(old('preferred_gender') === 'female')>Female</option>
                </select>
            </div>
            <div>
                <label class="form-label-base">Default Seats</label>
                <input type="number" name="default_seats" min="1" max="6" class="form-input-base"
                       value="{{ old('default_seats', 1) }}">
            </div>
        </div>
        <div>
            <button type="submit" class="btn-navy">
                <i class="bi bi-plus-circle"></i><span>Save Favorite Route</span>
            </button>
        </div>
    </form>
</div>

{{-- Quick Search Results --}}
@isset($selectedRoute)
<div class="card-surface p-6 mb-8 ring-2 ring-emerald-500/80 bg-emerald-50/20">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h2 class="section-title text-emerald-800 flex items-center gap-2">
            <i class="bi bi-lightning-charge-fill text-amber-500"></i>
            <span>Quick Search Results for "{{ $selectedRoute->label }}"</span>
        </h2>
        <span class="badge-emerald">{{ $matchingRides->count() }} {{ Str::plural('Ride', $matchingRides->count()) }}</span>
    </div>

    @if($matchingRides->isEmpty())
        <p class="text-[15px] text-slate-600">No upcoming rides with available seats matched this route.</p>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach($matchingRides as $ride)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <div>
                                <div class="font-bold text-[#0B1E3D] text-base">{{ $ride->driver_name }}</div>
                                <div class="text-sm text-slate-500">
                                    <i class="bi bi-star-fill text-amber-400 me-1"></i>{{ number_format($ride->driver_rating, 2) }} &bull; {{ $ride->vehicle_info }}
                                </div>
                            </div>
                            <span class="badge-emerald font-bold">৳{{ number_format($ride->price_per_seat, 2) }}/seat</span>
                        </div>
                        <div class="space-y-1.5 text-sm text-slate-700 mb-4">
                            <div><i class="bi bi-geo-alt text-[#0B1E3D] me-1.5"></i>{{ $ride->pickup_point }} &rarr; {{ $ride->destination }}</div>
                            <div><i class="bi bi-calendar-event text-amber-500 me-1.5"></i>{{ $ride->departure_time->format('d M Y, h:i A') }}</div>
                            <div><i class="bi bi-person-check text-emerald-600 me-1.5"></i>Available Seats: <strong>{{ $ride->available_seats }}</strong> &bull; Gender: {{ ucfirst($ride->gender_preference) }}</div>
                        </div>
                    </div>
                    <form action="{{ route('quick-bookings.store') }}" method="POST" class="flex items-center gap-2.5 pt-3 border-t border-slate-100">
                        @csrf
                        <input type="hidden" name="ride_id" value="{{ $ride->id }}">
                        <input type="hidden" name="favorite_route_id" value="{{ $selectedRoute->id }}">
                        <input type="hidden" name="pickup_stop" value="{{ $selectedRoute->pickup_point }}">
                        <input type="number" name="seats_booked" min="1" max="{{ $ride->available_seats }}"
                               value="{{ min($selectedRoute->default_seats, $ride->available_seats) }}"
                               class="form-input-base min-h-[40px] w-20 text-center">
                        <button type="submit" class="btn-emerald flex-1 min-h-[40px] py-2 text-sm">
                            <i class="bi bi-check2-circle"></i><span>Quick Book</span>
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endisset

{{-- Saved Favorite Routes Cards --}}
<div class="mb-8">
    <h2 class="section-title flex items-center gap-2 mb-4">
        <i class="bi bi-bookmark-check-fill text-amber-500"></i>
        <span>Saved Routes</span>
    </h2>

    @if($routes->isEmpty())
        <div class="card-surface p-10 text-center">
            <img src="{{ asset('images/theme/empty-rides.svg') }}" alt="No saved favorite routes" class="w-40 h-auto mx-auto mb-4">
            <h3 class="text-lg font-semibold text-[#0B1E3D]">No favorite routes saved yet.</h3>
            <p class="text-[15px] text-slate-500 mt-1">Add your daily commute route above for one-click quick booking.</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($routes as $route)
                <div class="card-surface-hover p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <h3 class="text-lg font-bold text-[#0B1E3D]">{{ $route->label }}</h3>
                            <span class="badge-navy shrink-0">{{ $route->preferred_time ? substr($route->preferred_time, 0, 5) : 'Flexible' }}</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[15px] font-medium text-slate-800 mb-4">
                            {{ $route->pickup_point }} <span class="text-amber-500 mx-1">&rarr;</span> {{ $route->destination }}
                        </div>
                        <div class="flex flex-wrap gap-2 mb-5">
                            <span class="badge-slate"><i class="bi bi-gender-ambiguous"></i> {{ ucfirst($route->preferred_gender) }}</span>
                            <span class="badge-emerald"><i class="bi bi-person-check"></i> {{ $route->default_seats }} seat(s)</span>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200 space-y-2.5">
                        <form action="{{ route('favorite-routes.quick-search', $route->id) }}" method="GET" class="flex gap-2">
                            <input type="date" name="date" value="{{ $defaultDate }}" class="form-input-base min-h-[38px] py-1 text-sm flex-1">
                            <button type="submit" class="btn-sm-navy shrink-0">
                                <i class="bi bi-search"></i><span>Search This Route</span>
                            </button>
                        </form>
                        <div class="flex gap-2">
                            <a href="{{ route('favorite-routes.edit', $route->id) }}" class="btn-sm-outline flex-1">
                                <i class="bi bi-pencil-square"></i><span>Edit</span>
                            </a>
                            <form action="{{ route('favorite-routes.destroy', $route->id) }}" method="POST" class="flex-1" onsubmit="return confirm('Delete this favorite route?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[38px] px-3 py-1.5 text-sm font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg cursor-pointer">
                                    <i class="bi bi-trash"></i><span>Delete</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Quick Booking History --}}
<div class="card-surface overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
        <h2 class="section-title flex items-center gap-2">
            <i class="bi bi-ticket-perforated-fill text-emerald-600"></i>
            <span>Recent Quick Bookings</span>
        </h2>
        <span class="badge-emerald">{{ $bookings->count() }} Total</span>
    </div>
    @if($bookings->isEmpty())
        <p class="p-6 text-[15px] text-slate-500">No quick bookings yet. Run a Quick Search on any favorite route to reserve seats.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[15px]">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="px-6 py-3.5">#</th>
                        <th class="px-6 py-3.5">Ride</th>
                        <th class="px-6 py-3.5">Pickup Stop</th>
                        <th class="px-6 py-3.5">Seats</th>
                        <th class="px-6 py-3.5">Total Fare</th>
                        <th class="px-6 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($bookings as $booking)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 text-slate-500">#{{ $booking->id }}</td>
                            <td class="px-6 py-3.5">
                                @if($booking->ride)
                                    <div class="font-semibold text-[#0B1E3D]">{{ $booking->ride->pickup_point }} &rarr; {{ $booking->ride->destination }}</div>
                                    <div class="text-xs text-slate-500">{{ $booking->ride->departure_time->format('d M Y, h:i A') }}</div>
                                @else
                                    Ride #{{ $booking->ride_id }}
                                @endif
                            </td>
                            <td class="px-6 py-3.5">{{ $booking->pickup_stop }}</td>
                            <td class="px-6 py-3.5">{{ $booking->seats_booked }}</td>
                            <td class="px-6 py-3.5 font-bold text-emerald-700">৳{{ number_format($booking->total_fare, 2) }}</td>
                            <td class="px-6 py-3.5"><span class="badge-emerald">{{ ucfirst($booking->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
