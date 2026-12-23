@extends('layouts.app')
@section('title', $profileUser->name . ' — Rating & Profile')

@section('content')
@php
    $profileInitials = collect(explode(' ', trim($profileUser->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div class="flex items-center gap-4">
        <div class="w-16 h-16 rounded-full bg-gradient-to-br from-[#0B1E3D] to-[#163A6C] text-white font-bold text-xl flex items-center justify-center shrink-0 shadow-sm ring-2 ring-amber-400/40">
            {{ $profileInitials ?: 'BR' }}
        </div>
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="page-title">{{ $profileUser->name }}</h1>
                @if($profileUser->isTrustedVerified())
                    <span class="badge-emerald"><i class="bi bi-patch-check-fill"></i> Verified Trusted</span>
                @endif
            </div>
            <div class="text-[15px] text-slate-600 mt-1 flex flex-wrap items-center gap-2">
                <span class="badge-navy uppercase">{{ $profileUser->role }}</span>
                <span>Student ID: <code>{{ $profileUser->student_id }}</code></span>
                @if($profileUser->home_area)
                    <span>&bull; Home Area: {{ $profileUser->home_area }}</span>
                @endif
            </div>
        </div>
    </div>
    <a href="{{ url()->previous() }}" class="btn-outline-navy self-start sm:self-center">Back</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    {{-- Rating Summary & Distribution --}}
    <div class="lg:col-span-4 space-y-6">
        <div class="card-surface p-6">
            <div class="text-sm font-medium text-slate-500 mb-2">Average Rating</div>
            <div class="flex items-baseline gap-2.5 mb-3">
                <span class="text-4xl font-extrabold text-[#0B1E3D]">
                    {{ $ratingCount > 0 ? number_format($averageRating, 2) : 'N/A' }}
                </span>
                @if($ratingCount > 0)
                    <span class="text-amber-400 text-2xl"><i class="bi bi-star-fill"></i></span>
                    <span class="text-sm text-slate-500">/ 5.00 ({{ $ratingCount }} {{ Str::plural('review', $ratingCount) }})</span>
                @else
                    <span class="text-sm text-slate-500">No verified ratings yet</span>
                @endif
            </div>

            <div class="text-sm text-slate-600 mb-4 flex items-center gap-1.5">
                <i class="bi bi-check-circle-fill text-emerald-600"></i>
                <span>Completed Trips: <strong class="text-[#0B1E3D]">{{ $completedTripsCount }}</strong></span>
            </div>

            @if($ratingCount > 0)
                <div class="pt-4 border-t border-slate-200 space-y-2">
                    @foreach($starDistribution as $star => $count)
                        @php $pct = $ratingCount > 0 ? round(($count / $ratingCount) * 100) : 0; @endphp
                        <div class="flex items-center gap-2.5 text-sm">
                            <span class="w-10 text-slate-700 font-medium">{{ $star }} <i class="bi bi-star-fill text-amber-400"></i></span>
                            <div class="flex-1 h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-amber-400 rounded-full" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="w-6 text-right text-slate-500">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card-surface p-6">
            <h2 class="section-title mb-3">Profile &amp; Privacy</h2>
            @if($profileUser->isDriver() && $profileUser->vehicle)
                <div class="text-[15px] mb-3">
                    <div class="font-semibold text-[#0B1E3D]">{{ $profileUser->vehicle->summary }}</div>
                    <div class="text-sm text-slate-500">{{ $profileUser->vehicle->seat_capacity }} seats &bull; {{ strtoupper($profileUser->vehicle->fuel_type) }}</div>
                </div>
            @endif

            @if($canViewContact)
                <div class="text-sm text-emerald-700 space-y-1">
                    <div><i class="bi bi-telephone-fill me-1.5"></i>{{ $profileUser->phone }}</div>
                    <div><i class="bi bi-envelope-fill me-1.5"></i>{{ $profileUser->email }}</div>
                </div>
            @else
                <div class="text-sm text-slate-500">
                    <i class="bi bi-shield-lock-fill me-1.5"></i>Contact info hidden (visible only during active bookings).
                </div>
            @endif
        </div>
    </div>

    {{-- Verified Feedback List --}}
    <div class="lg:col-span-8">
        <div class="card-surface p-6">
            <h2 class="section-title flex items-center gap-2 mb-5">
                <i class="bi bi-chat-square-quote text-amber-500"></i>
                <span>Verified Trip Feedback</span>
            </h2>
            <div class="divide-y divide-slate-200">
                @forelse($ratings as $rating)
                    <div class="py-4 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <strong class="text-[#0B1E3D]">{{ $rating->rater->name ?? 'BRACU Student' }}</strong>
                                <span class="badge-slate capitalize">{{ $rating->rater_role }}</span>
                                @if($rating->ride)
                                    <span class="text-sm text-slate-500">
                                        {{ $rating->ride->originPoint->name ?? 'Origin' }} &rarr; {{ $rating->ride->destinationPoint->name ?? 'Destination' }}
                                    </span>
                                @endif
                            </div>
                            <span class="text-amber-400">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="bi {{ $i <= $rating->stars ? 'bi-star-fill' : 'bi-star' }}"></i>
                                @endfor
                            </span>
                        </div>
                        @if($rating->comment)
                            <p class="text-[15px] text-slate-700 mb-1">{{ $rating->comment }}</p>
                        @else
                            <p class="text-sm text-slate-400 italic mb-1">No written comment.</p>
                        @endif
                        <div class="text-xs text-slate-400">{{ $rating->created_at->format('d M Y, h:i A') }}</div>
                    </div>
                @empty
                    <div class="py-10 text-center text-slate-500">
                        No feedback received yet. Ratings appear here after completed trips.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
