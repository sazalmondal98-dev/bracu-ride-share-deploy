@extends('layouts.app')
@section('title', 'Analytics & Reports — Bracu Ride Share')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
    <div>
        <h1 class="page-title">Analytics &amp; Reports Dashboard</h1>
        <p class="text-[15px] text-slate-600 mt-1">Platform activity, popular pickup points, peak departure hours, and CSV exports.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.analytics.export', array_merge(request()->query(), ['type' => 'rides_per_area'])) }}" class="btn-sm-outline">
            <i class="bi bi-download"></i><span>Rides per Area (CSV)</span>
        </a>
        <a href="{{ route('admin.analytics.export', array_merge(request()->query(), ['type' => 'new_drivers_per_month'])) }}" class="btn-sm-outline">
            <i class="bi bi-download"></i><span>New Drivers/Month (CSV)</span>
        </a>
        <a href="{{ route('admin.analytics.export', array_merge(request()->query(), ['type' => 'most_reported_users'])) }}" class="btn-sm-outline text-rose-700 border-rose-200 hover:bg-rose-50">
            <i class="bi bi-download"></i><span>Most Reported Users (CSV)</span>
        </a>
    </div>
</div>

<form method="GET" action="{{ route('admin.analytics.index') }}" class="card-surface p-6 mb-8">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
        <div>
            <label class="form-label-base">Start Date</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="form-input-base">
        </div>
        <div>
            <label class="form-label-base">End Date</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="form-input-base">
        </div>
        <div>
            <label class="form-label-base">Area</label>
            <select name="area" class="form-select-base">
                <option value="">All Areas</option>
                @foreach($areas as $a)
                    <option value="{{ $a }}" @selected($area === $a)>{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-navy flex-1">Apply Filters</button>
            <a href="{{ route('admin.analytics.index') }}" class="btn-outline-navy">Reset</a>
        </div>
    </div>
</form>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="card-surface p-6">
        <div class="text-sm font-medium text-slate-500">Total Users</div>
        <div class="text-3xl font-bold text-[#0B1E3D] mt-1">{{ $summary['total_users'] }}</div>
    </div>
    <div class="card-surface p-6">
        <div class="text-sm font-medium text-slate-500">Active Rides</div>
        <div class="text-3xl font-bold text-[#0F2942] mt-1">{{ $summary['active_rides'] }}</div>
    </div>
    <div class="card-surface p-6">
        <div class="text-sm font-medium text-slate-500">Completed Trips</div>
        <div class="text-3xl font-bold text-emerald-600 mt-1">{{ $summary['completed_trips'] }}</div>
    </div>
    <div class="card-surface p-6">
        <div class="text-sm font-medium text-slate-500">Approved Drivers</div>
        <div class="text-3xl font-bold text-amber-600 mt-1">{{ $summary['approved_drivers'] }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="card-surface p-6">
        <h2 class="section-title mb-4">Popular Pickup Points</h2>
        <canvas id="pickupPointsChart"></canvas>
    </div>
    <div class="card-surface p-6">
        <h2 class="section-title mb-4">Peak Departure Hours</h2>
        <canvas id="peakHoursChart"></canvas>
    </div>
    <div class="lg:col-span-2 card-surface p-6">
        <h2 class="section-title mb-4">New Drivers Per Month</h2>
        <canvas id="newDriversChart" height="80"></canvas>
    </div>
</div>

<div class="card-surface overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70">
        <h2 class="section-title">Most Reported Users</h2>
        <p class="text-sm text-slate-500 mt-0.5">Counts include filed complaints in the selected date range. Area filtering uses the origin area of a linked booking.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-[15px]">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-3.5">Student ID</th>
                    <th class="px-6 py-3.5">User</th>
                    <th class="px-6 py-3.5">Role</th>
                    <th class="px-6 py-3.5">Reports</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($mostReportedUsers as $reportedUser)
                    <tr>
                        <td class="px-6 py-3.5"><code>{{ $reportedUser->reportedUser->student_id ?? 'N/A' }}</code></td>
                        <td class="px-6 py-3.5 font-medium text-[#0B1E3D]">{{ $reportedUser->reportedUser->name ?? 'Unknown User' }}</td>
                        <td class="px-6 py-3.5 capitalize">{{ $reportedUser->reportedUser->role ?? 'N/A' }}</td>
                        <td class="px-6 py-3.5"><span class="badge-rose">{{ $reportedUser->complaint_count }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">No reports match the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    new Chart(document.getElementById('pickupPointsChart'), {
        type: 'bar',
        data: {
            labels: @json($popularPickupPoints->pluck('point_name')),
            datasets: [{
                label: 'Rides',
                data: @json($popularPickupPoints->pluck('total')),
                backgroundColor: '#0B1E3D',
                borderRadius: 6
            }]
        },
        options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    new Chart(document.getElementById('peakHoursChart'), {
        type: 'line',
        data: {
            labels: @json($peakHours->pluck('hour')->map(fn($h) => $h . ':00')),
            datasets: [{
                label: 'Departures',
                data: @json($peakHours->pluck('total')),
                borderColor: '#10B981',
                backgroundColor: 'rgba(16, 185, 129, 0.15)',
                fill: true,
                tension: 0.3
            }]
        },
        options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    new Chart(document.getElementById('newDriversChart'), {
        type: 'bar',
        data: {
            labels: @json($newDriversPerMonth->pluck('month')),
            datasets: [{
                label: 'New Drivers',
                data: @json($newDriversPerMonth->pluck('total')),
                backgroundColor: '#F59E0B',
                borderRadius: 6
            }]
        },
        options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
</script>
@endsection
