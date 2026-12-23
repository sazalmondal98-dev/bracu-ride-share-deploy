@extends('layouts.app')
@section('title', 'Admin Dashboard — Bracu Ride Share')

@section('content')
{{-- Compact Welcome Hero Banner --}}
<div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0B1E3D] via-[#0F2942] to-[#163A63] text-white p-6 sm:p-7 mb-6 shadow-md">
    <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-amber-400/15 blur-3xl pointer-events-none"></div>
    <div class="relative flex flex-col md:flex-row md:items-center md:justify-between gap-6">
        <div class="space-y-3 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-400/30 text-amber-300 text-xs font-semibold">
                <i class="bi bi-shield-lock-fill"></i>
                <span>Admin Control Center</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Welcome back, {{ auth()->user()->name }}</h1>
            <p class="text-sm sm:text-[15px] text-slate-200 leading-relaxed">
                Verify driver licenses, manage approved pickup points &amp; route distances, and oversee community trust &amp; safety.
            </p>
            <div class="flex flex-wrap items-center gap-3 pt-1">
                <a href="#pending-drivers"
                   class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl font-bold text-sm bg-amber-400 hover:bg-amber-300 text-[#0B1E3D] shadow-sm transition">
                    <i class="bi bi-person-check-fill"></i>
                    <span>Review Pending Drivers</span>
                    @if(($stats['pending_drivers'] ?? 0) > 0)
                        <span class="px-2 py-0.5 text-xs font-extrabold rounded-full bg-[#0B1E3D] text-amber-300">{{ $stats['pending_drivers'] }}</span>
                    @endif
                </a>
            </div>
        </div>

        {{-- Admin Trust, Safety & Analytics Illustration --}}
        <div class="hidden md:block w-56 lg:w-64 shrink-0">
            <svg viewBox="0 0 260 140" class="w-full h-auto" role="img" aria-label="Trust, safety, and analytics illustration">
                <rect x="8" y="10" width="244" height="120" rx="18" fill="rgba(255,255,255,0.08)" stroke="rgba(255,255,255,0.16)" stroke-width="1.2"/>
                {{-- Verification Shield --}}
                <path d="M72 32 L102 44 V70 C102 89 89 104 72 112 C55 104 42 89 42 70 V44 Z" fill="rgba(16,185,129,0.22)" stroke="#10B981" stroke-width="2.2"/>
                <path d="M60 71 L68 79 L85 61" fill="none" stroke="#FFFFFF" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
                {{-- Analytics Chart Bars --}}
                <rect x="130" y="76" width="16" height="32" rx="4" fill="rgba(255,255,255,0.28)"/>
                <rect x="154" y="60" width="16" height="48" rx="4" fill="#F59E0B"/>
                <rect x="178" y="46" width="16" height="62" rx="4" fill="#38BDF8"/>
                <rect x="202" y="34" width="16" height="74" rx="4" fill="#10B981"/>
                <line x1="124" y1="112" x2="226" y2="112" stroke="rgba(255,255,255,0.28)" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
        </div>
    </div>
</div>

{{-- Quick Secondary Actions --}}
<div class="flex flex-wrap items-center justify-between gap-3 mb-7">
    <span class="text-sm font-semibold text-slate-500 uppercase tracking-wider">Admin Tools</span>
    <div class="flex flex-wrap gap-2.5">
        <a href="{{ route('admin.complaints.index') }}" class="btn-danger">
            <i class="bi bi-flag-fill"></i><span>Complaints &amp; Logs</span>
            @if(($stats['pending_complaints'] ?? 0) > 0)
                <span class="px-2 py-0.5 text-xs font-bold bg-white text-rose-700 rounded-full">{{ $stats['pending_complaints'] }}</span>
            @endif
        </a>
        <a href="{{ route('admin.analytics.index') }}" class="btn-navy">
            <i class="bi bi-bar-chart-line"></i><span>Analytics &amp; Reports</span>
        </a>
    </div>
</div>

{{-- Quick Section Jump Bar --}}
<div class="flex flex-wrap items-center gap-2 mb-6 pb-3 border-b border-slate-200">
    <a href="#pending-drivers" class="px-3.5 py-2 rounded-xl text-sm font-semibold bg-[#0B1E3D] text-white shadow-2xs">
        <i class="bi bi-person-check-fill text-amber-400 me-1.5"></i>Pending Drivers ({{ $stats['pending_drivers'] }})
    </a>
    <a href="#areas-routes" class="px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-geo-alt-fill text-amber-500 me-1.5"></i>Areas &amp; Pickup Points
    </a>
    <a href="#route-distances" class="px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-signpost-split text-slate-500 me-1.5"></i>Route Distances
    </a>
    <a href="#flagged-ratings" class="px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-shield-exclamation text-rose-500 me-1.5"></i>Flagged Ratings ({{ $stats['flagged_ratings'] }})
    </a>
    <a href="{{ route('admin.complaints.index') }}" class="px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-flag-fill text-rose-500 me-1.5"></i>Complaints ({{ $stats['pending_complaints'] ?? 0 }})
    </a>
    <a href="{{ route('admin.analytics.index') }}" class="px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-bar-chart-line-fill text-emerald-600 me-1.5"></i>Analytics
    </a>
</div>

{{-- Stat Cards --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
    <div class="card-surface p-5 text-center">
        <div class="text-sm font-medium text-slate-500">Total Users</div>
        <div class="text-2xl font-bold text-[#0B1E3D] mt-1">{{ $stats['total_users'] }}</div>
    </div>
    <div class="card-surface p-5 text-center border-amber-300 bg-amber-50/30">
        <div class="text-sm font-medium text-amber-800">Pending Drivers</div>
        <div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['pending_drivers'] }}</div>
    </div>
    <div class="card-surface p-5 text-center">
        <div class="text-sm font-medium text-slate-500">Approved Drivers</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['approved_drivers'] }}</div>
    </div>
    <div class="card-surface p-5 text-center">
        <div class="text-sm font-medium text-slate-500">Pickup Points</div>
        <div class="text-2xl font-bold text-[#0B1E3D] mt-1">{{ $stats['pickup_points'] }}</div>
    </div>
    <div class="card-surface p-5 text-center">
        <div class="text-sm font-medium text-slate-500">Route Pairs</div>
        <div class="text-2xl font-bold text-[#0B1E3D] mt-1">{{ $stats['route_pairs'] }}</div>
    </div>
    <div class="card-surface p-5 text-center">
        <div class="text-sm font-medium text-slate-500">Active Rides</div>
        <div class="text-2xl font-bold text-[#0F2942] mt-1">{{ $stats['active_rides'] }}</div>
    </div>
    <div class="card-surface p-5 text-center">
        <div class="text-sm font-medium text-slate-500">Completed Trips</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['completed_trips'] }}</div>
    </div>
    <div class="card-surface p-5 text-center {{ $stats['flagged_ratings'] > 0 ? 'border-rose-300 bg-rose-50/30' : '' }}">
        <div class="text-sm font-medium text-slate-500">Flagged Ratings</div>
        <div class="text-2xl font-bold mt-1 {{ $stats['flagged_ratings'] > 0 ? 'text-rose-600' : 'text-slate-600' }}">{{ $stats['flagged_ratings'] }}</div>
    </div>
    <div class="card-surface p-5 text-center border-rose-300 bg-rose-50/30">
        <div class="text-sm font-medium text-rose-800">Pending Complaints</div>
        <div class="text-2xl font-bold text-rose-600 mt-1">{{ $stats['pending_complaints'] ?? 0 }}</div>
        <a href="{{ route('admin.complaints.index') }}" class="text-xs font-semibold text-rose-700 hover:underline mt-1 inline-block">Review &rarr;</a>
    </div>
    <div class="card-surface p-5 text-center">
        <div class="text-sm font-medium text-slate-500">Logged Actions</div>
        <div class="text-2xl font-bold text-[#0B1E3D] mt-1">{{ $stats['logged_admin_actions'] ?? 0 }}</div>
        <a href="{{ route('admin.complaints.index') }}" class="text-xs font-semibold text-[#0B1E3D] hover:underline mt-1 inline-block">Audit Log &rarr;</a>
    </div>
</div>

{{-- Pending Driver Applications --}}
<div id="pending-drivers" class="card-surface overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
        <div class="flex items-center gap-2">
            <i class="bi bi-shield-check text-amber-500 text-lg"></i>
            <h2 class="section-title">Pending Driver Applications</h2>
        </div>
        <span class="badge-amber">{{ $pendingDrivers->count() }} Pending</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-4">Student</th>
                    <th class="px-6 py-4">Student ID</th>
                    <th class="px-6 py-4">License No.</th>
                    <th class="px-6 py-4">Vehicle &amp; Fuel Profile</th>
                    <th class="px-6 py-4">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 text-[15px]">
                @forelse($pendingDrivers as $driver)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-[#0B1E3D]">{{ $driver->name }}</div>
                            <div class="text-sm text-slate-500">{{ $driver->email }} &bull; {{ $driver->phone }}</div>
                        </td>
                        <td class="px-6 py-4"><code>{{ $driver->student_id }}</code></td>
                        <td class="px-6 py-4"><code>{{ $driver->license_number }}</code></td>
                        <td class="px-6 py-4">
                            @if($driver->vehicle)
                                <div class="font-medium text-slate-900">{{ $driver->vehicle->summary }}</div>
                                <div class="text-sm text-slate-500">{{ $driver->vehicle->seat_capacity }} seats &bull; {{ strtoupper($driver->vehicle->fuel_type) }} ({{ $driver->vehicle->fuel_efficiency_km_per_unit }} km/unit)</div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('admin.drivers.approve', $driver) }}">
                                    @csrf
                                    <button class="inline-flex items-center justify-center min-h-[38px] px-4 py-1.5 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg cursor-pointer">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.drivers.reject', $driver) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="text" name="rejection_reason" class="form-input-base min-h-[38px] py-1.5 text-sm w-44" placeholder="Rejection reason..." required>
                                    <button class="inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 text-sm font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg cursor-pointer">Reject</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">No pending driver applications.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Predefined Areas, Pickup Points, Route Distances & Driver Overview --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8" id="areas-routes">
    <div class="lg:col-span-5 space-y-6">
        {{-- Manage Areas --}}
        <div class="card-surface p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="section-title flex items-center gap-2"><i class="bi bi-map text-amber-500"></i>Manage Areas</h3>
                <span class="badge-slate">{{ $areas->count() }}</span>
            </div>
            <form method="POST" action="{{ route('admin.areas.store') }}" class="flex gap-2 mb-4">
                @csrf
                <input type="text" name="name" class="form-input-base min-h-[40px] py-1.5 text-sm" placeholder="Area name" required maxlength="100">
                <button class="btn-sm-navy shrink-0">Add area</button>
            </form>
            <div class="max-h-64 overflow-y-auto space-y-2 pr-1">
                @forelse($areas as $area)
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('admin.areas.update', $area) }}" class="flex items-center gap-2 flex-1">
                            @csrf @method('PUT')
                            <input type="text" name="name" value="{{ $area->name }}" class="form-input-base min-h-[38px] py-1 text-sm" required maxlength="100" aria-label="Area name">
                            <button class="btn-sm-outline shrink-0">Save</button>
                        </form>
                        <form method="POST" action="{{ route('admin.areas.destroy', $area) }}" onsubmit="return confirm('Delete this area? It must have no pickup points.')">
                            @csrf @method('DELETE')
                            <button class="inline-flex items-center justify-center min-h-[38px] px-3 py-1 text-sm font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg cursor-pointer" aria-label="Delete {{ $area->name }}">Delete</button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No areas configured yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Add Approved Pickup Point --}}
        <div class="card-surface p-6">
            <h3 class="section-title flex items-center gap-2 mb-4"><i class="bi bi-geo-alt-fill text-amber-500"></i>Add Approved Pickup Point</h3>
            <form method="POST" action="{{ route('admin.pickup-points.store') }}" class="space-y-3">
                @csrf
                <input type="text" name="name" class="form-input-base min-h-[42px] text-sm" placeholder="Point Name (e.g., Rampura Bridge)" required>
                <select name="area_id" class="form-select-base min-h-[42px] text-sm" required>
                    <option value="">Select area</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->id }}">{{ $area->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="landmark" class="form-input-base min-h-[42px] text-sm" placeholder="Nearby Landmark">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_campus_gate" value="1" id="is_gate" class="w-4 h-4 rounded border-slate-300 text-[#0B1E3D]">
                    <span>This is a BRACU Campus Gate</span>
                </label>
                <button class="btn-navy w-full min-h-[42px] text-sm">Add Pickup Point</button>
            </form>
        </div>

        {{-- All Drivers & Trust Status --}}
        <div class="card-surface overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                <h3 class="section-title flex items-center gap-2"><i class="bi bi-people text-amber-500"></i>All Drivers</h3>
                <span class="badge-slate">{{ $allDrivers->count() }}</span>
            </div>
            <div class="overflow-x-auto max-h-80">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Driver</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Trust</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($allDrivers as $driver)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#0B1E3D]">{{ $driver->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $driver->vehicle->plate_number ?? 'No vehicle' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="uppercase {{ $driver->driver_status === 'approved' ? 'badge-emerald' : ($driver->driver_status === 'pending' ? 'badge-amber' : 'badge-rose') }}">
                                        {{ $driver->driver_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <strong>{{ number_format($driver->trust_score, 1) }}</strong>
                                    @if($driver->isTrustedVerified())
                                        <span class="badge-emerald ml-1">Verified</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">No drivers registered yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="lg:col-span-7 space-y-6">
        {{-- Configure Route Distance & Toll --}}
        <div id="route-distances" class="card-surface p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="section-title flex items-center gap-2"><i class="bi bi-signpost-split text-amber-500"></i>Predefined Route Distance &amp; Toll</h3>
                <span class="badge-slate">{{ $routeDistances->count() }} Routes</span>
            </div>
            <form method="POST" action="{{ route('admin.route-distances.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 mb-5">
                @csrf
                <div class="sm:col-span-4">
                    <select name="from_point_id" class="form-select-base min-h-[40px] py-1.5 text-sm" required>
                        @foreach($pickupPoints as $p)
                            <option value="{{ $p->id }}">{{ $p->display_label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-4">
                    <select name="to_point_id" class="form-select-base min-h-[40px] py-1.5 text-sm" required>
                        @foreach($pickupPoints as $p)
                            <option value="{{ $p->id }}" @selected($p->is_campus_gate)>{{ $p->display_label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <input type="number" step="0.1" name="distance_km" class="form-input-base min-h-[40px] py-1.5 text-sm" placeholder="km" required>
                </div>
                <div class="sm:col-span-2">
                    <input type="number" step="1" name="default_toll_bdt" class="form-input-base min-h-[40px] py-1.5 text-sm" placeholder="Toll ৳" value="0" required>
                </div>
                <div class="sm:col-span-12">
                    <button class="btn-sm-navy">Save Route Distance</button>
                </div>
            </form>

            <div class="overflow-x-auto max-h-64 border border-slate-200 rounded-xl">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">From</th>
                            <th class="px-4 py-3">To</th>
                            <th class="px-4 py-3">Distance</th>
                            <th class="px-4 py-3">Default Toll</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($routeDistances as $rd)
                            <tr>
                                <td class="px-4 py-2.5">{{ $rd->fromPoint->name }}</td>
                                <td class="px-4 py-2.5">{{ $rd->toPoint->name }}</td>
                                <td class="px-4 py-2.5 font-semibold">{{ $rd->distance_km }} km</td>
                                <td class="px-4 py-2.5">৳{{ number_format($rd->default_toll_bdt, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No routes configured yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Approved Pickup Points --}}
        <div class="card-surface p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="section-title flex items-center gap-2"><i class="bi bi-pin-map-fill text-amber-500"></i>Approved Pickup Points</h3>
                <span class="badge-slate">{{ $pickupPoints->count() }} Points</span>
            </div>
            <div class="max-h-96 overflow-y-auto divide-y divide-slate-200 pr-1">
                @forelse($pickupPoints as $point)
                    <div class="py-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-semibold text-[#0B1E3D] text-[15px]">{{ $point->name }}</span>
                                <span class="badge-slate ml-1">{{ $point->areaRecord?->name ?? $point->area }}</span>
                                @if($point->is_campus_gate)
                                    <span class="badge-navy ml-1">Campus Gate</span>
                                @endif
                                @if($point->landmark)
                                    <div class="text-sm text-slate-500 mt-0.5">{{ $point->landmark }}</div>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('admin.pickup-points.destroy', $point) }}" onsubmit="return confirm('Delete this pickup point?')">
                                @csrf @method('DELETE')
                                <button class="text-sm font-medium text-rose-600 hover:underline cursor-pointer">Delete point</button>
                            </form>
                        </div>
                        <details class="mt-2">
                            <summary class="text-xs font-semibold text-[#0B1E3D] hover:text-amber-600 cursor-pointer">Edit point</summary>
                            <form method="POST" action="{{ route('admin.pickup-points.update', $point) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end mt-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                                @csrf @method('PUT')
                                <div class="sm:col-span-6"><label class="block text-xs font-medium text-slate-600 mb-1">Name</label><input name="name" value="{{ $point->name }}" class="form-input-base min-h-[36px] py-1 text-sm" required></div>
                                <div class="sm:col-span-6"><label class="block text-xs font-medium text-slate-600 mb-1">Area</label><select name="area_id" class="form-select-base min-h-[36px] py-1 text-sm" required>@foreach($areas as $area)<option value="{{ $area->id }}" @selected($point->area_id === $area->id)>{{ $area->name }}</option>@endforeach</select></div>
                                <div class="sm:col-span-7"><label class="block text-xs font-medium text-slate-600 mb-1">Nearby landmark</label><input name="landmark" value="{{ $point->landmark }}" class="form-input-base min-h-[36px] py-1 text-sm"></div>
                                <div class="sm:col-span-5 flex items-center justify-between gap-2">
                                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-700"><input type="checkbox" name="is_campus_gate" value="1" id="gate-{{ $point->id }}" @checked($point->is_campus_gate)> Campus gate</label>
                                    <button class="btn-sm-outline">Save</button>
                                </div>
                            </form>
                        </details>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No pickup points configured yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Flagged Ratings & Fraud Detection Moderation --}}
<div id="flagged-ratings" class="card-surface overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-slate-200 bg-rose-50/60 flex items-center gap-2 text-rose-800 font-semibold">
        <i class="bi bi-shield-exclamation text-lg"></i>
        <span>Flagged Ratings &amp; Fraud Detection Queue</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-[15px]">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-4">Rater &rarr; Ratee</th>
                    <th class="px-6 py-4">Rating &amp; Comment</th>
                    <th class="px-6 py-4">Fraud Risk Score</th>
                    <th class="px-6 py-4">Detected Signals</th>
                    <th class="px-6 py-4">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($flaggedRatings as $fr)
                    <tr>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-[#0B1E3D]">{{ $fr->rater->name ?? 'Unknown' }} &rarr; {{ $fr->ratee->name ?? 'Unknown' }}</div>
                            <div class="text-xs text-slate-500">Booking #{{ $fr->booking_id }} &bull; IP: {{ $fr->ip_address ?? 'N/A' }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-amber-500 font-bold">{{ $fr->stars }} ★</div>
                            <div class="text-sm text-slate-700">{{ $fr->comment ?? 'No comment' }}</div>
                        </td>
                        <td class="px-6 py-4"><span class="badge-rose">{{ $fr->fraud_score }} / 100</span></td>
                        <td class="px-6 py-4">
                            <ul class="list-disc pl-4 text-sm text-slate-600 space-y-0.5">
                                @foreach($fr->fraud_reasons ?? [] as $reason)
                                    <li>{{ $reason }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('admin.ratings.approve', $fr) }}">
                                    @csrf
                                    <button class="inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg cursor-pointer">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.ratings.reject', $fr) }}">
                                    @csrf
                                    <button class="inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 text-sm font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg cursor-pointer">Reject</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">No suspicious ratings flagged for review.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- User Emergency Contacts --}}
<div class="card-surface overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
        <div class="flex items-center gap-2 font-semibold text-[#0B1E3D]">
            <i class="bi bi-shield-fill-exclamation text-rose-600"></i>
            <span>User Emergency Contacts</span>
        </div>
        <span class="badge-slate">{{ $emergencyContacts->filter(fn ($u) => $u->hasEmergencyContact())->count() }} / {{ $emergencyContacts->count() }} Configured</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-[15px]">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-4">User</th>
                    <th class="px-6 py-4">Role</th>
                    <th class="px-6 py-4">Emergency Contact</th>
                    <th class="px-6 py-4">Phone &amp; Email</th>
                    <th class="px-6 py-4">Relation</th>
                    <th class="px-6 py-4">Same-Gender Only</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($emergencyContacts as $u)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-[#0B1E3D]">{{ $u->name }}</div>
                            <div class="text-xs text-slate-500"><code>{{ $u->student_id }}</code> &bull; {{ $u->phone }}</div>
                        </td>
                        <td class="px-6 py-4"><span class="badge-slate uppercase">{{ $u->role }}</span></td>
                        <td class="px-6 py-4">
                            @if($u->hasEmergencyContact())
                                <span class="font-semibold text-slate-900">{{ $u->emergency_contact_name }}</span>
                            @else
                                <span class="text-sm text-slate-400">Not set</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($u->emergency_contact_phone)
                                <div>{{ $u->emergency_contact_phone }}</div>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                            @if($u->emergency_contact_email)
                                <div class="text-xs text-slate-500">{{ $u->emergency_contact_email }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4">{{ $u->emergency_contact_relation ?: '—' }}</td>
                        <td class="px-6 py-4">
                            @if($u->same_gender_only)
                                <span class="badge-emerald">Enabled</span>
                            @else
                                <span class="text-sm text-slate-400">Off</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-slate-500">No non-admin users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
