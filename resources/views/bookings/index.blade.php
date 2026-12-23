@extends('layouts.app')
@section('title', 'My Bookings — Bracu Ride Share')

@section('content')
<div class="flex flex-wrap items-center gap-2 mb-5 pb-3 border-b border-slate-200">
    <a href="{{ route('bookings.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#0B1E3D] text-white shadow-2xs">
        <i class="bi bi-ticket-perforated-fill text-amber-400 me-1.5"></i>My Bookings
    </a>
    <a href="{{ route('fare-ledger.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-receipt text-amber-500 me-1.5"></i>Monthly Fare Ledger
    </a>
    <a href="{{ route('calculator.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-calculator text-slate-400 me-1.5"></i>Fare Estimator
    </a>
</div>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div>
        <h1 class="page-title">Current &amp; Past Bookings</h1>
        <p class="text-[15px] text-slate-600 mt-1">Trusted Buddy &amp; Carpool Squad requests are prioritized at the top.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        <span class="badge-slate"><i class="bi bi-shield-lock-fill text-[#0B1E3D]"></i> Contact info visible only during active bookings</span>
        <a href="{{ route('safety.index') }}" class="btn-outline-navy"><i class="bi bi-shield-check text-emerald-600"></i><span>Safety Center</span></a>
    </div>
</div>

{{-- Current / Active Bookings --}}
<div class="card-surface overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2 font-semibold text-[#0B1E3D]">
        <i class="bi bi-clock-history text-amber-500 text-lg"></i>
        <span>Current Active Bookings (Pending / Confirmed)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-[15px]">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-4">Route &amp; Departure</th>
                    <th class="px-6 py-4">{{ $user->isDriver() ? 'Rider & Contact' : 'Driver, Vehicle & Contact' }}</th>
                    <th class="px-6 py-4">Distance &amp; Share</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Payment</th>
                    <th class="px-6 py-4">Actions &amp; Safety</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($currentBookings as $booking)
                    @php
                        $counterparty = $user->isDriver() ? $booking->rider : $booking->ride->driver;
                        $isTrustedPeer = in_array($counterparty->id, $trustedPeerIds ?? [], true);
                    @endphp
                    <tr class="{{ $isTrustedPeer ? 'bg-amber-50/30' : 'hover:bg-slate-50/70' }} align-top">
                        <td class="px-6 py-5">
                            <div class="font-semibold text-[#0B1E3D]">{{ $booking->ride->originPoint->name }} &rarr; {{ $booking->ride->destinationPoint->name }}</div>
                            <div class="text-sm text-slate-500 mt-0.5">{{ $booking->ride->departure_time->format('d M Y, h:i A') }}</div>
                            @if($isTrustedPeer)
                                <span class="badge-navy mt-2"><i class="bi bi-star-fill text-amber-400"></i> Trusted Buddy / Squad Priority</span>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <div class="font-semibold text-[#0B1E3D]">
                                {{ $counterparty->name }} (<code>{{ $counterparty->student_id }}</code>)
                                @if(!$user->isDriver() && ($booking->ride->driver_verified || $booking->ride->driver->isTrustedVerified()))
                                    <span class="badge-emerald ml-1"><i class="bi bi-patch-check-fill"></i> Verified</span>
                                @endif
                            </div>
                            @if(!$user->isDriver())
                                <div class="text-sm text-slate-500 mt-0.5">
                                    {{ $booking->ride->vehicle_summary }}
                                </div>
                            @endif
                            <div class="text-sm text-emerald-700 mt-1">
                                <i class="bi bi-telephone-fill me-1"></i>{{ $counterparty->phone }} &bull;
                                <i class="bi bi-envelope-fill ms-1 me-1"></i>{{ $counterparty->email }}
                            </div>
                            @if(in_array($booking->status, ['confirmed', 'completed'], true) && $user->canViewPaymentDetailsOf($counterparty) && $counterparty->paymentMethod)
                                <div class="text-xs text-slate-500 mt-1">Reimbursement: {{ ucfirst(str_replace('_', ' ', $counterparty->paymentMethod->method)) }}@if($counterparty->paymentMethod->wallet_identifier) · {{ $counterparty->paymentMethod->wallet_identifier }}@endif</div>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <div>{{ $booking->distance_km }} km &bull; <strong class="text-emerald-700">৳{{ number_format($booking->netFareShare(), 2) }}</strong></div>
                            <div class="text-xs text-slate-500 mt-0.5">0% Profit Split</div>
                            @if($booking->loyalty_discount_amount > 0)
                                <div class="text-xs text-emerald-700">Loyalty saved ৳{{ number_format($booking->loyalty_discount_amount, 2) }} (base ৳{{ number_format($booking->calculated_fare_share, 2) }})</div>
                            @endif
                            <div class="text-xs text-slate-500">Total Ride: ৳{{ number_format($booking->ride->total_non_profit_cost, 2) }}</div>
                        </td>
                        <td class="px-6 py-5">
                            <span class="uppercase {{ $booking->status === 'confirmed' ? 'badge-emerald' : 'badge-amber' }}">
                                {{ $booking->status }}
                            </span>
                        </td>
                        <td class="px-6 py-5">
                            @php
                                $activeLedger = $booking->fareLedger;
                                $activeDriverPref = $booking->ride->driver->paymentMethod?->method;
                                $activeMethodLabel = match($activeLedger?->payment_method) {
                                    'bkash' => 'bKash',
                                    'nagad' => 'Nagad',
                                    'cash', 'cash_on_hand' => 'Cash',
                                    default => ucfirst((string) $activeLedger?->payment_method),
                                };
                            @endphp
                            @if($booking->status === 'confirmed')
                                @if($activeLedger && $activeLedger->payment_status === 'settled')
                                    <div class="flex flex-col items-start gap-1.5">
                                        <span class="badge-emerald whitespace-nowrap">
                                            <i class="bi bi-check-circle-fill"></i>
                                            {{ $user->isDriver() ? 'Received' : 'Paid' }} &check; &bull; {{ $activeMethodLabel }}
                                        </span>
                                        <a href="{{ route('bookings.receipt', $booking) }}"
                                           class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold text-[#0B1E3D] bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-full transition whitespace-nowrap">
                                            <i class="bi bi-receipt"></i> View Receipt
                                        </a>
                                    </div>
                                @elseif($user->isDriver())
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($activeDriverPref === 'cash_on_hand')
                                            <span class="badge-slate whitespace-nowrap"><i class="bi bi-cash-stack"></i> Cash on Hand</span>
                                        @endif
                                        <span class="badge-amber whitespace-nowrap"><i class="bi bi-hourglass-split"></i> Pending Payment</span>
                                    </div>
                                @else
                                    <div class="flex flex-col items-start gap-1.5">
                                        <span class="badge-amber whitespace-nowrap"><i class="bi bi-exclamation-circle"></i> Unpaid / Due</span>
                                        <a href="{{ route('bookings.pay', $booking) }}"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-sm font-semibold text-white bg-[#0B1E3D] hover:bg-[#163668] rounded-full shadow-2xs transition whitespace-nowrap">
                                            <i class="bi bi-wallet2 text-amber-400"></i>
                                            <span>Pay Fare</span>
                                        </a>
                                    </div>
                                @endif
                            @else
                                <div class="flex flex-col items-start gap-1">
                                    <span class="badge-slate whitespace-nowrap">Awaiting Driver</span>
                                    @if(!$user->isDriver())
                                        <span class="text-xs text-slate-400">Pay opens after accept</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex flex-wrap gap-2">
                                @if($user->isDriver() && $booking->status === 'pending')
                                    <form method="POST" action="{{ route('bookings.status', $booking) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="confirmed">
                                        <button class="inline-flex items-center justify-center min-h-[36px] px-3 py-1 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg cursor-pointer">Accept</button>
                                    </form>
                                    <form method="POST" action="{{ route('bookings.status', $booking) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="declined">
                                        <button class="inline-flex items-center justify-center min-h-[36px] px-3 py-1 text-sm font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg cursor-pointer">Decline</button>
                                    </form>
                                @elseif($user->isDriver() && $booking->status === 'confirmed')
                                    @if(!$booking->ride->isConfirmed())
                                        <form method="POST" action="{{ route('rides.confirm', $booking->ride) }}" onsubmit="return confirm('Confirm this ride? Once confirmed, you cannot cancel it and you can end the ride when it finishes.')">
                                            @csrf
                                            <button class="inline-flex items-center justify-center min-h-[36px] px-3 py-1 text-sm font-semibold text-[#0B1E3D] bg-amber-400 hover:bg-amber-500 rounded-lg cursor-pointer whitespace-nowrap">Confirm Ride</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('rides.complete', $booking->ride) }}" onsubmit="return confirm('Confirm end of this ride, create fare ledger, and open rating?')">
                                            @csrf
                                            <button class="btn-sm-navy">End Ride</button>
                                        </form>
                                    @endif
                                @endif

                                @if($user->isDriver() || $booking->ride->departure_time->gt(now()->addMinutes(config('rides.cancellation_cutoff_minutes', 120))))
                                    <form method="POST" action="{{ route('bookings.status', $booking) }}" onsubmit="return confirm('Cancel this booking?')">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="cancelled">
                                        <button class="btn-sm-outline">Cancel</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('safety.bookings.share', $booking) }}">
                                    @csrf
                                    <button class="inline-flex items-center gap-1 min-h-[36px] px-3 py-1 text-sm font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg cursor-pointer" title="Share driver, plate & route with emergency contact">
                                        <i class="bi bi-share-fill"></i> Share
                                    </button>
                                </form>

                                <a href="{{ route('complaints.index', ['reported_user_id' => $counterparty->id, 'booking_id' => $booking->id]) }}"
                                   class="inline-flex items-center justify-center min-h-[36px] px-2.5 py-1 text-sm font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg" title="Report User">
                                    <i class="bi bi-flag"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-slate-500">No active bookings right now.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Past Bookings --}}
<div class="card-surface overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2 font-semibold text-slate-700">
        <i class="bi bi-archive text-slate-500 text-lg"></i>
        <span>Past Bookings (Completed / Cancelled / Declined)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-[15px]">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-4">Route &amp; Date</th>
                    <th class="px-6 py-4">{{ $user->isDriver() ? 'Rider' : 'Driver' }}</th>
                    <th class="px-6 py-4">Contact Visibility</th>
                    <th class="px-6 py-4">Distance &amp; Fare Share</th>
                    <th class="px-6 py-4">Payment</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Rating &amp; Report</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($pastBookings as $booking)
                    @php
                        $counterparty = $user->isDriver() ? $booking->rider : $booking->ride->driver;
                        $canSee = $user->canViewContactOf($counterparty);
                        $myRating = $booking->ratingBy($user);
                    @endphp
                    <tr class="hover:bg-slate-50/70 align-top">
                        <td class="px-6 py-5">
                            <div class="font-semibold text-[#0B1E3D]">{{ $booking->ride->originPoint->name }} &rarr; {{ $booking->ride->destinationPoint->name }}</div>
                            <div class="text-sm text-slate-500">{{ $booking->ride->departure_time->format('d M Y, h:i A') }}</div>
                        </td>
                        <td class="px-6 py-5">
                            <a href="{{ route('users.ratings', $counterparty) }}" class="font-semibold text-[#0B1E3D] hover:text-amber-600">
                                {{ $counterparty->name }}
                            </a>
                            @php $cpAvg = $counterparty->averageRating(); @endphp
                            @if($cpAvg > 0)
                                <div class="text-sm text-amber-500 font-medium">
                                    <i class="bi bi-star-fill"></i> {{ number_format($cpAvg, 2) }}
                                </div>
                            @endif
                            @if($booking->status === 'completed' && $user->canViewPaymentDetailsOf($counterparty) && $counterparty->paymentMethod)
                                <div class="text-xs text-slate-500 mt-0.5">Reimbursement: {{ ucfirst(str_replace('_', ' ', $counterparty->paymentMethod->method)) }}@if($counterparty->paymentMethod->wallet_identifier) &middot; {{ $counterparty->paymentMethod->wallet_identifier }}@endif</div>
                            @endif
                        </td>
                        <td class="px-6 py-5 text-sm">
                            @if($canSee)
                                <span class="text-slate-600">{{ $counterparty->phone }} (Active on another ride)</span>
                            @else
                                <span class="text-slate-400"><i class="bi bi-eye-slash-fill me-1"></i>Hidden (No active booking)</span>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <div class="font-semibold text-[#0B1E3D]">৳{{ number_format($booking->netFareShare(), 2) }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">{{ $booking->distance_km }} km &bull; 0% Profit Split</div>
                        </td>
                        <td class="px-6 py-5">
                            @if($booking->isCompleted())
                                @php
                                    $ledger = $booking->fareLedger;
                                    $driverPref = $booking->ride->driver->paymentMethod?->method;
                                    $methodLabel = match($ledger?->payment_method) {
                                        'bkash' => 'bKash',
                                        'nagad' => 'Nagad',
                                        'cash', 'cash_on_hand' => 'Cash',
                                        default => ucfirst((string) $ledger?->payment_method),
                                    };
                                @endphp
                                @if($ledger && $ledger->payment_status === 'settled')
                                    <div class="flex flex-col items-start gap-1.5">
                                        <span class="badge-emerald whitespace-nowrap">
                                            <i class="bi bi-check-circle-fill"></i>
                                            {{ $user->isDriver() ? 'Received' : 'Paid' }} &check; &bull; {{ $methodLabel }}
                                        </span>
                                        @if($ledger->settled_at)
                                            <span class="text-xs text-slate-400">{{ $ledger->settled_at->format('d M Y') }}</span>
                                        @endif
                                        <a href="{{ route('bookings.receipt', $booking) }}"
                                           class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold text-[#0B1E3D] bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-full transition whitespace-nowrap">
                                            <i class="bi bi-receipt"></i> View Receipt
                                        </a>
                                    </div>
                                @elseif($user->isDriver())
                                    <div class="flex flex-col items-start gap-1.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($driverPref === 'cash_on_hand')
                                                <span class="badge-slate whitespace-nowrap"><i class="bi bi-cash-stack"></i> Cash on Hand</span>
                                            @endif
                                            <span class="badge-amber whitespace-nowrap"><i class="bi bi-hourglass-split"></i> Pending Payment</span>
                                        </div>
                                        @if($driverPref === 'cash_on_hand' && $ledger)
                                            <form method="POST" action="{{ route('fare-ledger.settle', $ledger) }}" onsubmit="return confirm('Mark this cash reimbursement as received?')">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="payment_method" value="cash">
                                                <button type="submit" class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-full shadow-2xs transition cursor-pointer whitespace-nowrap">
                                                    <i class="bi bi-check2-circle"></i> Mark as Received
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <div class="flex flex-col items-start gap-1.5">
                                        <span class="badge-amber whitespace-nowrap"><i class="bi bi-exclamation-circle"></i> Unpaid / Due</span>
                                        <a href="{{ route('bookings.pay', $booking) }}"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-sm font-semibold text-white bg-[#0B1E3D] hover:bg-[#163668] rounded-full shadow-2xs transition whitespace-nowrap">
                                            <i class="bi bi-wallet2 text-amber-400"></i>
                                            <span>Pay Fare</span>
                                        </a>
                                    </div>
                                @endif
                            @else
                                <span class="text-xs text-slate-400">&mdash;</span>
                            @endif
                        </td>
                        <td class="px-6 py-5"><span class="badge-slate uppercase">{{ $booking->status }}</span></td>
                        <td class="px-6 py-5">
                            <div class="flex flex-wrap items-center gap-2">
                                @if($booking->isCompleted())
                                    @if($myRating)
                                        @php
                                            $ratingBadgeClass = match($myRating->moderation_status) {
                                                'flagged' => 'badge-amber',
                                                'rejected' => 'badge-rose',
                                                default => 'badge-emerald',
                                            };
                                        @endphp
                                        <a href="{{ route('users.ratings', $counterparty) }}"
                                           class="{{ $ratingBadgeClass }} hover:opacity-85 transition whitespace-nowrap"
                                           title="{{ $myRating->comment ? '“' . $myRating->comment . '”' : 'View rating on profile' }}">
                                            <i class="bi bi-star-fill text-amber-500"></i>
                                            <span>{{ number_format($myRating->stars, 1) }} Rated</span>
                                            @if($myRating->moderation_status === 'flagged')
                                                <span class="text-[11px] font-semibold">(Reviewing)</span>
                                            @elseif($myRating->moderation_status === 'rejected')
                                                <span class="text-[11px] font-semibold">(Rejected)</span>
                                            @endif
                                        </a>
                                    @else
                                        <a href="{{ route('bookings.ratings.create', $booking) }}"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-sm font-semibold text-[#0B1E3D] bg-amber-400 hover:bg-amber-500 rounded-full shadow-2xs transition whitespace-nowrap">
                                            <i class="bi bi-star-fill"></i>
                                            <span>{{ $user->isDriver() ? 'Rate Rider' : 'Rate Driver' }}</span>
                                        </a>
                                    @endif
                                @else
                                    <span class="text-xs font-medium text-slate-400 whitespace-nowrap">Completed trips only</span>
                                @endif

                                <a href="{{ route('complaints.index', ['reported_user_id' => $counterparty->id, 'booking_id' => $booking->id]) }}"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-full transition whitespace-nowrap">
                                    <i class="bi bi-flag"></i><span>Report</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-8 text-center text-slate-500">No past bookings found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
