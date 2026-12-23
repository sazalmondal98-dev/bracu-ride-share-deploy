@extends('layouts.app')
@section('title', 'Rate Your Trip — Bracu Ride Share')

@section('content')
@php
    $rateeRole = $isRider ? 'Driver' : 'Rider';
    $rateeRoleBadge = $isRider
        ? (($ratee->isTrustedVerified() || $ratee->isApprovedDriver()) ? 'Verified Driver' : 'Driver')
        : 'BRACU Rider';
    $rateeInitials = collect(explode(' ', trim($ratee->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $rateeAvg = $ratee->averageRating();
    $rateeCount = $ratee->ratingCount();
    $quickTags = $isRider
        ? ['On time', 'Safe driving', 'Clean car', 'Polite & friendly', 'Smooth commute']
        : ['On time', 'Polite & friendly', 'Respectful passenger', 'Easy pickup', 'Smooth commute'];
    $fareShare = $booking->netFareShare();
    $pickupName = $booking->pickupPoint->name ?? $booking->ride->originPoint->name ?? 'Pickup';
    $originName = $booking->ride->originPoint->name ?? 'Origin';
    $destinationName = $booking->ride->destinationPoint->name ?? 'BRACU Campus';
    $paymentLabel = ($canViewPayment && $ratee->paymentMethod)
        ? ucfirst(str_replace('_', ' ', $ratee->paymentMethod->method))
        : 'In-person / Cash';
@endphp

<div class="max-w-5xl mx-auto">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-7">
        <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-900 mb-2">
                <i class="bi bi-star-fill text-amber-500"></i>
                <span>Completed Trip Feedback</span>
            </span>
            <h1 class="page-title">Rate Your {{ $rateeRole }}</h1>
            <p class="text-[15px] text-slate-600 mt-1">Share honest feedback to keep the BRACU carpool community safe and reliable.</p>
        </div>
        <a href="{{ route('bookings.index') }}" class="btn-outline-navy self-start sm:self-center">
            <i class="bi bi-arrow-left"></i><span>Back to Bookings</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        {{-- Left Column: Main Rating Card --}}
        <div class="lg:col-span-7 card-surface p-6 sm:p-8 shadow-md">
            {{-- Counterparty Profile Header --}}
            <div class="flex flex-wrap items-center justify-between gap-4 pb-6 mb-6 border-b border-slate-200">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="w-14 h-14 rounded-full bg-gradient-to-br from-[#0B1E3D] to-[#163A6C] text-white font-bold text-lg flex items-center justify-center shrink-0 shadow-sm ring-2 ring-amber-400/40">
                        {{ $rateeInitials ?: 'BR' }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold text-[#0B1E3D] truncate">{{ $ratee->name }}</h2>
                            <span class="badge-emerald">
                                <i class="bi {{ $isRider ? 'bi-patch-check-fill' : 'bi-person-check-fill' }}"></i>
                                <span>{{ $rateeRoleBadge }}</span>
                            </span>
                        </div>
                        <div class="text-sm text-slate-500 mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-1">
                            <span class="inline-flex items-center gap-1 font-medium text-slate-700">
                                <i class="bi bi-star-fill text-amber-400"></i>
                                @if($rateeCount > 0)
                                    <span>{{ number_format($rateeAvg, 2) }} ({{ $rateeCount }} {{ Str::plural('review', $rateeCount) }})</span>
                                @else
                                    <span>New {{ strtolower($rateeRole) }}</span>
                                @endif
                            </span>
                            <span>&bull;</span>
                            <span>{{ $rateeCompletedTripsCount }} completed {{ Str::plural('trip', $rateeCompletedTripsCount) }}</span>
                            @if($ratee->home_area)
                                <span>&bull;</span>
                                <span>{{ $ratee->home_area }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <a href="{{ route('users.ratings', $ratee) }}" class="text-xs font-semibold text-[#0B1E3D] hover:text-amber-600 whitespace-nowrap">
                    View Profile &rarr;
                </a>
            </div>

            {{-- Rating Form --}}
            <form method="POST" action="{{ route('bookings.ratings.store', $booking) }}" id="rateTripForm" class="space-y-6">
                @csrf
                <input type="hidden" name="stars" id="ratingStarsInput" value="{{ old('stars', '') }}">

                {{-- Interactive 5-Star Selector --}}
                <div class="rounded-2xl bg-slate-50/90 border border-slate-200 p-5 text-center">
                    <label class="block text-[15px] font-semibold text-[#0B1E3D] mb-3">
                        How was your trip with {{ $ratee->name }}?
                    </label>

                    <div class="inline-flex items-center justify-center gap-2 sm:gap-3" role="radiogroup" aria-label="Star rating">
                        @for($star = 1; $star <= 5; $star++)
                            <button type="button"
                                    class="star-btn p-1.5 rounded-xl transition-transform duration-150 hover:scale-110 focus:outline-none focus:ring-2 focus:ring-amber-400 cursor-pointer text-slate-300"
                                    data-value="{{ $star }}"
                                    aria-label="Rate {{ $star }} out of 5 stars"
                                    aria-checked="false"
                                    role="radio">
                                <svg class="w-10 h-10 sm:w-11 sm:h-11 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M12 2.25l2.955 6.077 6.705.975-4.83 4.71 1.14 6.648L12 17.52l-5.97 3.14 1.14-6.648-4.83-4.71 6.705-.975L12 2.25z"/>
                                </svg>
                            </button>
                        @endfor
                    </div>

                    <div id="ratingLabel" class="mt-2.5 text-sm font-semibold text-slate-500 min-h-[22px]">
                        Tap a star to rate your trip
                    </div>
                    <p id="ratingRequiredError" class="hidden mt-1.5 text-sm font-medium text-rose-600">
                        Please select a star rating between 1 and 5.
                    </p>
                    @error('stars')
                        <p class="mt-1.5 text-sm font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Quick Feedback Chips --}}
                <div>
                    <div class="text-sm font-semibold text-slate-700 mb-2.5">
                        Quick highlights <span class="font-normal text-slate-400">(optional — click to add)</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($quickTags as $tag)
                            <button type="button"
                                    class="quick-tag-btn px-3.5 py-1.5 rounded-full text-sm font-medium border border-slate-200 bg-slate-50 text-slate-700 hover:border-amber-400 hover:bg-amber-50 hover:text-[#0B1E3D] transition cursor-pointer"
                                    data-tag="{{ $tag }}">
                                + {{ $tag }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Comment Box --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="ratingComment" class="block text-[15px] font-semibold text-[#0B1E3D]">Additional Comments</label>
                        <span id="commentCharCount" class="text-xs text-slate-400">0 / 500</span>
                    </div>
                    <textarea name="comment"
                              id="ratingComment"
                              rows="4"
                              maxlength="500"
                              class="form-input-base w-full min-h-[116px] py-3"
                              placeholder="Share a quick note about your trip (optional)...">{{ old('comment') }}</textarea>
                    @error('comment')
                        <p class="mt-1.5 text-sm font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-col sm:flex-row gap-3 pt-1">
                    <button type="submit" class="btn-navy flex-1 min-h-[48px] text-base">
                        <i class="bi bi-check2-circle"></i>
                        <span>Submit Rating</span>
                    </button>
                    <a href="{{ route('bookings.index') }}"
                       class="btn-outline-navy min-h-[48px] text-sm whitespace-nowrap">
                        Cancel / Back to Bookings
                    </a>
                </div>
            </form>

            {{-- Subtle Report Link --}}
            <div class="mt-6 pt-5 border-t border-slate-200 flex items-center justify-between flex-wrap gap-2">
                <span class="text-xs text-slate-400">Ratings are checked automatically to keep feedback authentic.</span>
                <a href="{{ route('complaints.index', ['reported_user_id' => $ratee->id, 'booking_id' => $booking->id]) }}"
                   class="inline-flex items-center gap-1.5 text-sm font-medium text-rose-600 hover:text-rose-700 hover:underline">
                    <i class="bi bi-flag"></i>
                    <span>Report an issue</span>
                </a>
            </div>
        </div>

        {{-- Right Column: Visual Route & Trip Summary Card --}}
        <aside class="lg:col-span-5 card-surface overflow-hidden shadow-md">
            {{-- Route Map Illustration Header --}}
            <div class="bg-gradient-to-br from-[#0B1E3D] to-[#0F2942] px-6 pt-6 pb-5 text-white">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <span class="text-xs font-semibold uppercase tracking-wider text-amber-300">Trip Summary</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-200 border border-emerald-400/30">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Completed</span>
                    </span>
                </div>

                {{-- Clean SVG Route Illustration --}}
                <div class="rounded-2xl bg-white/10 border border-white/15 p-4 backdrop-blur-xs">
                    <svg viewBox="0 0 360 110" class="w-full h-auto" role="img" aria-label="Route from {{ $originName }} to {{ $destinationName }}">
                        <defs>
                            <pattern id="routeGrid" width="20" height="20" patternUnits="userSpaceOnUse">
                                <path d="M 20 0 L 0 0 0 20" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="1"/>
                            </pattern>
                        </defs>
                        <rect width="360" height="110" rx="12" fill="url(#routeGrid)" />

                        {{-- Curved route path --}}
                        <path d="M 46 62 C 115 22, 245 22, 314 62" fill="none" stroke="rgba(245,158,11,0.35)" stroke-width="6" stroke-linecap="round"/>
                        <path d="M 46 62 C 115 22, 245 22, 314 62" fill="none" stroke="#F59E0B" stroke-width="2.5" stroke-dasharray="6 5" stroke-linecap="round"/>

                        {{-- Origin Pickup Pin --}}
                        <circle cx="46" cy="62" r="14" fill="rgba(245,158,11,0.22)"/>
                        <circle cx="46" cy="62" r="7" fill="#F59E0B" stroke="#FFFFFF" stroke-width="2"/>

                        {{-- Midpoint Car Badge --}}
                        <rect x="162" y="18" width="36" height="24" rx="12" fill="#FFFFFF"/>
                        <path d="M172 32l1.6-4.2A1.8 1.8 0 0 1 175.3 26.6h9.4a1.8 1.8 0 0 1 1.7 1.2l1.6 4.2m-16 0h16m-16 0v3a1 1 0 0 0 1 1h1.2a1 1 0 0 0 1-1v-1h9.6v1a1 1 0 0 0 1 1h1.2a1 1 0 0 0 1-1v-3" fill="none" stroke="#0B1E3D" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>

                        {{-- Destination Campus Marker --}}
                        <circle cx="314" cy="62" r="14" fill="rgba(16,185,129,0.22)"/>
                        <path d="M314 48c-5.5 0-10 4.4-10 9.8 0 6.8 10 16.2 10 16.2s10-9.4 10-16.2c0-5.4-4.5-9.8-10-9.8z" fill="#10B981" stroke="#FFFFFF" stroke-width="1.8"/>
                        <circle cx="314" cy="57.5" r="3.2" fill="#FFFFFF"/>
                    </svg>

                    <div class="flex items-center justify-between gap-3 mt-2 text-xs">
                        <div class="min-w-0">
                            <div class="text-slate-300">Pickup</div>
                            <div class="font-semibold text-white truncate">{{ $pickupName }}</div>
                        </div>
                        <div class="text-amber-300 font-semibold shrink-0">{{ $booking->distance_km }} km</div>
                        <div class="min-w-0 text-right">
                            <div class="text-slate-300">Campus Drop-off</div>
                            <div class="font-semibold text-white truncate">{{ $destinationName }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Key-Value Trip Summary Rows --}}
            <div class="p-6 divide-y divide-slate-200 text-[15px]">
                <div class="pb-3.5 flex items-start justify-between gap-4">
                    <span class="text-slate-500">Route</span>
                    <span class="font-semibold text-[#0B1E3D] text-right">{{ $originName }} &rarr; {{ $destinationName }}</span>
                </div>
                <div class="py-3.5 flex items-start justify-between gap-4">
                    <span class="text-slate-500">Date &amp; Time</span>
                    <span class="font-medium text-slate-800 text-right">{{ $booking->ride->departure_time->format('d M Y, h:i A') }}</span>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-4">
                    <span class="text-slate-500">Distance</span>
                    <span class="font-medium text-slate-800">{{ $booking->distance_km }} km</span>
                </div>
                <div class="py-3.5 flex items-start justify-between gap-4">
                    <span class="text-slate-500">Fare Share</span>
                    <div class="text-right">
                        <span class="font-bold text-[#0B1E3D]">৳{{ number_format($fareShare, 2) }}</span>
                        @if((float) $booking->loyalty_discount_amount > 0)
                            <div class="text-xs text-emerald-700">Saved ৳{{ number_format($booking->loyalty_discount_amount, 2) }} loyalty</div>
                        @endif
                    </div>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-4">
                    <span class="text-slate-500">Payment Mode</span>
                    <span class="font-medium text-slate-800">{{ $paymentLabel }}</span>
                </div>
                <div class="pt-3.5 flex items-center justify-between gap-4">
                    <span class="text-slate-500">Trip Status</span>
                    <span class="badge-emerald uppercase">Completed</span>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const labels = {
        1: '1 - Bad',
        2: '2 - Poor',
        3: '3 - Okay',
        4: '4 - Good',
        5: '5 - Great!',
    };

    const starsInput = document.getElementById('ratingStarsInput');
    const starBtns = Array.from(document.querySelectorAll('.star-btn'));
    const ratingLabel = document.getElementById('ratingLabel');
    const requiredError = document.getElementById('ratingRequiredError');
    const commentBox = document.getElementById('ratingComment');
    const charCount = document.getElementById('commentCharCount');
    const form = document.getElementById('rateTripForm');

    let selected = parseInt(starsInput.value, 10) || 0;

    function renderStars(activeCount) {
        starBtns.forEach((btn) => {
            const val = parseInt(btn.dataset.value, 10);
            const isActive = val <= activeCount;
            btn.classList.toggle('text-amber-400', isActive);
            btn.classList.toggle('text-slate-300', !isActive);
            btn.setAttribute('aria-checked', val === selected ? 'true' : 'false');
        });

        if (activeCount > 0 && labels[activeCount]) {
            ratingLabel.textContent = labels[activeCount];
            ratingLabel.classList.remove('text-slate-500');
            ratingLabel.classList.add('text-amber-600');
        } else {
            ratingLabel.textContent = 'Tap a star to rate your trip';
            ratingLabel.classList.remove('text-amber-600');
            ratingLabel.classList.add('text-slate-500');
        }
    }

    starBtns.forEach((btn) => {
        const val = parseInt(btn.dataset.value, 10);

        btn.addEventListener('mouseenter', () => renderStars(val));
        btn.addEventListener('mouseleave', () => renderStars(selected));
        btn.addEventListener('click', () => {
            selected = val;
            starsInput.value = String(val);
            requiredError.classList.add('hidden');
            renderStars(selected);
        });
    });

    function updateCharCount() {
        charCount.textContent = `${commentBox.value.length} / 500`;
    }

    document.querySelectorAll('.quick-tag-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tag = btn.dataset.tag;
            const current = commentBox.value.trim();
            if (!current.toLowerCase().includes(tag.toLowerCase())) {
                const next = current ? `${current}, ${tag}` : tag;
                if (next.length <= 500) {
                    commentBox.value = next;
                    updateCharCount();
                }
            }
            btn.classList.add('border-amber-400', 'bg-amber-50', 'text-[#0B1E3D]');
        });
    });

    commentBox.addEventListener('input', updateCharCount);

    form.addEventListener('submit', (e) => {
        if (!selected || selected < 1 || selected > 5) {
            e.preventDefault();
            requiredError.classList.remove('hidden');
        }
    });

    renderStars(selected);
    updateCharCount();
})();
</script>
@endpush
