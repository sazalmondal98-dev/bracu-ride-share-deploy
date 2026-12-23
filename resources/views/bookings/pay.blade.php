@extends('layouts.app')
@section('title', 'Pay Fare Share — Bracu Ride Share')

@section('content')
@php
    $driverInitials = collect(explode(' ', trim($driver->name)))
        ->filter()
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->take(2)
        ->implode('');
    $driverPref = $driverPaymentMethod?->method;
    $defaultMethod = old('payment_method', match($driverPref) {
        'bkash' => 'bkash',
        'nagad' => 'nagad',
        default => 'cash',
    });
    $walletId = $driverPaymentMethod?->wallet_identifier;
    $defaultMethodLabel = match($defaultMethod) {
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        default => 'Cash on Hand',
    };
@endphp

<div class="max-w-5xl mx-auto pt-2 sm:pt-3 pb-8">
    <div class="mb-6">
        <a href="{{ route('bookings.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-[#0B1E3D] transition">
            <i class="bi bi-arrow-left"></i>
            <span>Back to Bookings</span>
        </a>
        <div class="mt-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Fare Payment &amp; Settlement</h1>
                <p class="text-[15px] text-slate-600 mt-1">
                    Confirm your non-profit cost-split reimbursement for this {{ $booking->isCompleted() ? 'completed' : 'confirmed' }} campus trip.
                </p>
            </div>
            <span class="badge-emerald self-start sm:self-auto">
                <i class="bi bi-patch-check-fill"></i> 0% Profit Split
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Payment Method & Confirmation --}}
        <div class="lg:col-span-7 card-surface p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-xl font-semibold text-[#0B1E3D]">Select Payment Method</h2>
                    <p class="text-sm text-slate-500 mt-0.5">Choose how you are reimbursing {{ $driver->name }}.</p>
                </div>
                @if($driverPref)
                    <span class="badge-amber whitespace-nowrap">
                        <i class="bi bi-star-fill"></i>
                        Driver prefers {{ $driverPref === 'cash_on_hand' ? 'Cash' : ucfirst($driverPref) }}
                    </span>
                @endif
            </div>

            <form method="POST" action="{{ route('bookings.pay.store', $booking) }}" id="fare-payment-form" class="space-y-5">
                @csrf

                <div class="space-y-3" role="radiogroup" aria-label="Payment method">
                    {{-- bKash --}}
                    <label class="payment-option-card group relative flex items-start gap-4 p-4 rounded-xl border-2 cursor-pointer transition-all {{ $defaultMethod === 'bkash' ? 'border-[#0B1E3D] bg-slate-50/90 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white' }}" data-method="bkash">
                        <input type="radio" name="payment_method" value="bkash" class="sr-only" {{ $defaultMethod === 'bkash' ? 'checked' : '' }} required>
                        <div class="w-11 h-11 rounded-xl bg-pink-50 text-pink-600 flex items-center justify-center shrink-0 text-xl">
                            <i class="bi bi-phone-fill"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#0B1E3D]">bKash</span>
                                <span class="payment-check w-5 h-5 rounded-full border-2 flex items-center justify-center text-xs {{ $defaultMethod === 'bkash' ? 'border-[#0B1E3D] bg-[#0B1E3D] text-white' : 'border-slate-300 text-transparent' }}">
                                    <i class="bi bi-check"></i>
                                </span>
                            </div>
                            <p class="text-sm text-slate-500 mt-0.5">Send money via bKash wallet and record your transaction reference.</p>
                        </div>
                    </label>

                    {{-- Nagad --}}
                    <label class="payment-option-card group relative flex items-start gap-4 p-4 rounded-xl border-2 cursor-pointer transition-all {{ $defaultMethod === 'nagad' ? 'border-[#0B1E3D] bg-slate-50/90 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white' }}" data-method="nagad">
                        <input type="radio" name="payment_method" value="nagad" class="sr-only" {{ $defaultMethod === 'nagad' ? 'checked' : '' }} required>
                        <div class="w-11 h-11 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0 text-xl">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#0B1E3D]">Nagad</span>
                                <span class="payment-check w-5 h-5 rounded-full border-2 flex items-center justify-center text-xs {{ $defaultMethod === 'nagad' ? 'border-[#0B1E3D] bg-[#0B1E3D] text-white' : 'border-slate-300 text-transparent' }}">
                                    <i class="bi bi-check"></i>
                                </span>
                            </div>
                            <p class="text-sm text-slate-500 mt-0.5">Transfer via Nagad mobile wallet and confirm your settlement.</p>
                        </div>
                    </label>

                    {{-- Cash on Hand --}}
                    <label class="payment-option-card group relative flex items-start gap-4 p-4 rounded-xl border-2 cursor-pointer transition-all {{ $defaultMethod === 'cash' ? 'border-[#0B1E3D] bg-slate-50/90 shadow-xs' : 'border-slate-200 hover:border-slate-300 bg-white' }}" data-method="cash">
                        <input type="radio" name="payment_method" value="cash" class="sr-only" {{ $defaultMethod === 'cash' ? 'checked' : '' }} required>
                        <div class="w-11 h-11 rounded-xl bg-slate-100 text-[#0B1E3D] flex items-center justify-center shrink-0 text-xl">
                            <i class="bi bi-cash-coin"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#0B1E3D]">Cash on Hand</span>
                                <span class="payment-check w-5 h-5 rounded-full border-2 flex items-center justify-center text-xs {{ $defaultMethod === 'cash' ? 'border-[#0B1E3D] bg-[#0B1E3D] text-white' : 'border-slate-300 text-transparent' }}">
                                    <i class="bi bi-check"></i>
                                </span>
                            </div>
                            <p class="text-sm text-slate-500 mt-0.5">Hand over exact fare share directly to the driver in person.</p>
                        </div>
                    </label>
                </div>

                @error('payment_method')
                    <p class="text-sm font-medium text-rose-600 flex items-center gap-1.5">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <span>{{ $message }}</span>
                    </p>
                @enderror

                {{-- Digital Wallet Details & Optional Reference Fields --}}
                <div id="digital-payment-details" class="{{ in_array($defaultMethod, ['bkash', 'nagad'], true) ? '' : 'hidden' }} rounded-xl border border-amber-200 bg-amber-50/70 p-5 space-y-4 transition-all">
                    <div class="flex items-center gap-2 text-sm font-semibold text-[#0B1E3D]">
                        <i class="bi bi-info-circle-fill text-amber-500"></i>
                        <span id="digital-method-heading">{{ $defaultMethod === 'nagad' ? 'Nagad' : 'bKash' }} Reimbursement Details</span>
                    </div>
                    @if($walletId && in_array($driverPref, ['bkash', 'nagad'], true))
                        <p class="text-sm text-slate-700">
                            Send <strong class="text-[#0B1E3D]">৳{{ number_format($payableAmount, 2) }}</strong> to {{ $driver->name }}'s {{ ucfirst($driverPref) }} number:
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-white border border-amber-200 font-mono font-semibold text-[#0B1E3D] ml-1">{{ $walletId }}</span>
                        </p>
                    @else
                        <p class="text-sm text-slate-700">
                            Send <strong class="text-[#0B1E3D]">৳{{ number_format($payableAmount, 2) }}</strong> to {{ $driver->name }} (<span class="font-mono">{{ $driver->phone }}</span>) via <span class="digital-method-name">{{ $defaultMethod === 'nagad' ? 'Nagad' : 'bKash' }}</span>, then record your reference below.
                        </p>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div>
                            <label for="sender_phone" class="block text-xs font-semibold text-slate-700 mb-1">Sender Mobile Number (Optional)</label>
                            <input type="text" id="sender_phone" name="sender_phone" value="{{ old('sender_phone', $user->phone) }}"
                                   placeholder="01XXXXXXXXX"
                                   class="form-input-base bg-white min-h-[42px] text-sm">
                            @error('sender_phone')
                                <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="payment_reference" class="block text-xs font-semibold text-slate-700 mb-1">Transaction ID / Reference (Optional)</label>
                            <input type="text" id="payment_reference" name="payment_reference" value="{{ old('payment_reference') }}"
                                   placeholder="e.g. TXN8K2M91P"
                                   class="form-input-base bg-white min-h-[42px] text-sm">
                            @error('payment_reference')
                                <p class="text-xs font-medium text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <p class="text-xs text-slate-500">Settlements are recorded on Bracu Ride Share with a printable receipt; no external wallet charge is processed automatically.</p>
                </div>

                {{-- Confirmation Summary Box --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="text-sm text-slate-600">
                        <div>Ready to settle <strong class="text-[#0B1E3D]">৳{{ number_format($payableAmount, 2) }}</strong></div>
                        <div class="text-xs text-slate-500">Method: <span id="confirm-method-label" class="font-semibold text-[#0B1E3D]">{{ $defaultMethodLabel }}</span> &bull; Instant printable receipt after confirmation</div>
                    </div>
                    <span class="badge-emerald self-start sm:self-auto whitespace-nowrap">
                        <i class="bi bi-shield-check"></i> Verified Split
                    </span>
                </div>

                <div class="pt-2 space-y-3">
                    <button type="submit"
                            class="w-full min-h-[50px] px-6 py-3 rounded-xl font-bold text-base bg-[#0B1E3D] hover:bg-[#163A5F] text-white shadow-md hover:shadow-lg transition-all duration-150 inline-flex items-center justify-center gap-2.5 cursor-pointer">
                        <i class="bi bi-check2-circle text-amber-400 text-lg"></i>
                        <span>Confirm &amp; Pay &bull; ৳{{ number_format($payableAmount, 2) }}</span>
                    </button>
                    <a href="{{ route('bookings.index') }}"
                       class="btn-outline-navy w-full min-h-[44px] justify-center">
                        <i class="bi bi-arrow-left"></i>
                        <span>Back to Bookings</span>
                    </a>
                </div>
            </form>
        </div>

        {{-- Right Column: Ride & Fare Breakdown Summary --}}
        <div class="lg:col-span-5 space-y-5">
            <div class="card-surface overflow-hidden">
                <div class="bg-[#0B1E3D] px-6 py-5 text-white">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-full bg-amber-400 text-[#0B1E3D] font-bold text-lg flex items-center justify-center shrink-0 shadow-xs">
                            {{ $driverInitials ?: 'DR' }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs uppercase tracking-wider text-amber-300 font-semibold">Driver &amp; Vehicle</div>
                            <div class="font-bold text-lg truncate">{{ $driver->name }}</div>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                @if($booking->ride->driver_verified || $driver->isTrustedVerified())
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/20 text-emerald-200 border border-emerald-400/30">
                                        <i class="bi bi-patch-check-fill"></i> Verified Driver
                                    </span>
                                @endif
                                @if($driver->averageRating() > 0)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-white/10 text-amber-300">
                                        <i class="bi bi-star-fill"></i> {{ number_format($driver->averageRating(), 2) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @if($booking->ride->vehicle_summary || $booking->ride->vehicle)
                        <div class="mt-3 pt-3 border-t border-white/10 text-xs text-slate-200 flex items-center gap-2">
                            <i class="bi bi-car-front-fill text-amber-400"></i>
                            <span>{{ $booking->ride->vehicle_summary ?: $booking->ride->vehicle?->summary }}</span>
                            @if($booking->ride->vehicle?->plate_number)
                                <span class="px-2 py-0.5 rounded bg-white/10 font-mono text-[11px]">{{ $booking->ride->vehicle->plate_number }}</span>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="p-6 space-y-5">
                    {{-- Route & Schedule --}}
                    <div class="space-y-3">
                        <div class="flex items-start gap-3">
                            <div class="flex flex-col items-center pt-1">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#0B1E3D]"></span>
                                <span class="w-0.5 h-6 bg-slate-200 my-0.5"></span>
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                            </div>
                            <div class="flex-1 min-w-0 space-y-2.5">
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pickup Stop</div>
                                    <div class="font-semibold text-[#0B1E3D] text-sm">{{ $booking->pickupPoint->name ?? $booking->ride->originPoint->name }}</div>
                                </div>
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Campus Gate / Drop-off</div>
                                    <div class="font-semibold text-[#0B1E3D] text-sm">{{ $booking->ride->destinationPoint->name }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100 text-sm">
                            <div>
                                <div class="text-xs text-slate-400">Date &amp; Time</div>
                                <div class="font-medium text-slate-700 mt-0.5">{{ $booking->ride->departure_time->format('d M Y, h:i A') }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-slate-400">Distance &amp; Seats</div>
                                <div class="font-medium text-slate-700 mt-0.5">{{ $booking->distance_km }} km &bull; {{ $booking->seats_booked }} seat(s)</div>
                            </div>
                        </div>
                    </div>

                    {{-- Fare Breakdown --}}
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2.5 text-sm">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Total Ride Fuel &amp; Toll</span>
                            <span class="font-semibold text-slate-800">৳{{ number_format($booking->ride->total_non_profit_cost, 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Your Equal Fare Share</span>
                            <span class="font-semibold text-slate-800">৳{{ number_format($booking->calculated_fare_share, 2) }}</span>
                        </div>
                        @if($booking->loyalty_discount_amount > 0)
                            <div class="flex items-center justify-between text-emerald-700">
                                <span>Loyalty Discount</span>
                                <span class="font-semibold">&minus;৳{{ number_format($booking->loyalty_discount_amount, 2) }}</span>
                            </div>
                        @endif
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Platform / Profit Fee</span>
                            <span class="badge-emerald text-[11px] py-0.5 px-2">0% Profit</span>
                        </div>
                        <div class="pt-2.5 border-t border-slate-200 flex items-center justify-between">
                            <span class="font-bold text-[#0B1E3D]">Total Payable Amount</span>
                            <span class="text-2xl font-extrabold text-[#0B1E3D]">৳{{ number_format($payableAmount, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.payment-option-card');
    const digitalPanel = document.getElementById('digital-payment-details');
    const digitalHeading = document.getElementById('digital-method-heading');
    const digitalNames = document.querySelectorAll('.digital-method-name');
    const confirmMethodLabel = document.getElementById('confirm-method-label');

    function methodLabel(method) {
        if (method === 'bkash') return 'bKash';
        if (method === 'nagad') return 'Nagad';
        return 'Cash on Hand';
    }

    function syncSelection(selectedMethod) {
        cards.forEach((card) => {
            const input = card.querySelector('input[type="radio"]');
            const check = card.querySelector('.payment-check');
            const isSelected = card.dataset.method === selectedMethod;

            input.checked = isSelected;
            card.classList.toggle('border-[#0B1E3D]', isSelected);
            card.classList.toggle('bg-slate-50/90', isSelected);
            card.classList.toggle('shadow-xs', isSelected);
            card.classList.toggle('border-slate-200', !isSelected);
            card.classList.toggle('bg-white', !isSelected);

            if (check) {
                check.classList.toggle('border-[#0B1E3D]', isSelected);
                check.classList.toggle('bg-[#0B1E3D]', isSelected);
                check.classList.toggle('text-white', isSelected);
                check.classList.toggle('border-slate-300', !isSelected);
                check.classList.toggle('text-transparent', !isSelected);
            }
        });

        const label = methodLabel(selectedMethod);
        if (confirmMethodLabel) confirmMethodLabel.textContent = label;

        if (selectedMethod === 'bkash' || selectedMethod === 'nagad') {
            if (digitalHeading) digitalHeading.textContent = label + ' Reimbursement Details';
            digitalNames.forEach((el) => { el.textContent = label; });
            digitalPanel?.classList.remove('hidden');
        } else {
            digitalPanel?.classList.add('hidden');
        }
    }

    cards.forEach((card) => {
        card.addEventListener('click', () => {
            syncSelection(card.dataset.method);
        });
    });
});
</script>
@endsection
