@extends('layouts.app')
@section('title', 'Shared Trip Safety Card — Bracu Ride Share')

@section('content')
<div class="max-w-2xl mx-auto py-4">
    <div class="card-surface p-6 sm:p-8 ring-2 ring-emerald-500/70">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <span class="badge-emerald mb-2"><i class="bi bi-shield-fill-check"></i> BRACU Ride Share Safety Card</span>
                <h1 class="page-title">{{ $share->route_summary }}</h1>
            </div>
            <span class="px-4 py-2 rounded-xl bg-[#0B1E3D] text-amber-300 font-bold text-base">{{ $share->vehicle_plate }}</span>
        </div>

        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-700 mb-6">
            Shared by <strong class="text-[#0B1E3D]">{{ $share->user->name }}</strong> (Student ID: <code>{{ $share->user->student_id }}</code>)
            with emergency contact <strong class="text-[#0B1E3D]">{{ $share->contact_name }}</strong> ({{ $share->contact_relation ?? 'Emergency Contact' }})
            on {{ $share->shared_at->format('d M Y, h:i A') }}.
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Driver Details</div>
                <div class="font-bold text-[#0B1E3D] text-base">{{ $share->driver_name }}</div>
                @if($share->driver_verified)
                    <span class="badge-emerald mt-2"><i class="bi bi-patch-check-fill"></i> Admin-Verified BRACU Driver</span>
                @else
                    <span class="badge-amber mt-2">Verification Pending</span>
                @endif
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Vehicle &amp; License Plate</div>
                <div class="font-bold text-[#0B1E3D] text-base"><code>{{ $share->vehicle_plate }}</code></div>
                <div class="text-sm text-slate-500 mt-1">{{ $share->vehicle_summary }}</div>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Planned Route</div>
                <div class="font-semibold text-[#0B1E3D] text-[15px]">{{ $share->route_summary }}</div>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Scheduled Departure</div>
                <div class="font-semibold text-[#0B1E3D] text-[15px]">{{ $share->departure_time->format('d M Y, h:i A') }}</div>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Shareable Summary Text</div>
            <div class="font-mono text-sm text-slate-700 break-words">{{ $share->shared_message }}</div>
        </div>
    </div>
</div>
@endsection
