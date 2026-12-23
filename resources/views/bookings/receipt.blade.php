@extends('layouts.app')
@section('title', 'Payment Receipt ' . $ledger->receiptNumber() . ' — Bracu Ride Share')

@section('content')
@php
    $methodLabel = match($ledger->payment_method) {
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'cash', 'cash_on_hand' => 'Cash on Hand',
        default => ucfirst((string) $ledger->payment_method),
    };
    $paidAt = ($ledger->settled_at ?? $ledger->updated_at)->format('d M Y, h:i A');
@endphp

<div class="max-w-2xl mx-auto pt-2 sm:pt-3 pb-8 print:max-w-full print:p-0">
    {{-- Top Navigation / Print Actions (hidden when printing) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5 print:hidden">
        <a href="{{ route('bookings.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-[#0B1E3D] transition">
            <i class="bi bi-arrow-left"></i>
            <span>Back to My Bookings</span>
        </a>
        <a href="{{ route('fare-ledger.index') }}" class="btn-sm-outline">
            <i class="bi bi-journal-text"></i>
            <span>Monthly Fare Ledger</span>
        </a>
    </div>

    {{-- Printable Receipt Slip --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-md overflow-hidden print:shadow-none print:border-slate-300 print:break-inside-avoid">
        {{-- Navy Header Bar --}}
        <div class="bg-[#0B1E3D] text-white px-6 sm:px-8 py-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/theme/bracu-crest.svg') }}" alt="Bracu Ride Share Crest" class="w-11 h-11 rounded-xl bg-white/10 p-1.5 shrink-0">
                <div>
                    <div class="text-lg font-extrabold tracking-tight leading-tight">Bracu Ride Share</div>
                    <div class="text-xs font-medium text-amber-300">Non-Profit Campus Carpool &bull; Payment Receipt</div>
                </div>
            </div>
            <div class="flex flex-col sm:items-end gap-1.5">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-200 border border-emerald-400/40 self-start sm:self-end">
                    <i class="bi bi-patch-check-fill"></i> PAID &check;
                </span>
                <div class="text-xs text-slate-200 font-mono">
                    Receipt: <strong class="text-white">{{ $ledger->receiptNumber() }}</strong>
                </div>
                <div class="text-[11px] text-slate-300">{{ $paidAt }}</div>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            {{-- 2-Column Grid: Rider Details & Driver / Vehicle Details --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Rider Details</div>
                    <div class="font-bold text-[#0B1E3D] text-[15px]">{{ $rider->name }}</div>
                    <div class="text-xs text-slate-600 mt-1">Student ID: <code>{{ $rider->student_id }}</code></div>
                    <div class="text-xs text-slate-500 mt-1">{{ $rider->phone }} &bull; {{ $rider->email }}</div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Driver &amp; Vehicle Details</div>
                    <div class="font-bold text-[#0B1E3D] text-[15px]">{{ $driver->name }}</div>
                    <div class="text-xs text-slate-600 mt-1">Student ID: <code>{{ $driver->student_id }}</code></div>
                    @if($booking->ride->vehicle_summary || $booking->ride->vehicle)
                        <div class="text-xs text-slate-600 mt-1 flex flex-wrap items-center gap-1.5">
                            <span>{{ $booking->ride->vehicle_summary ?: $booking->ride->vehicle?->summary }}</span>
                            @if($booking->ride->vehicle?->plate_number)
                                <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 font-mono font-semibold text-[#0B1E3D]">{{ $booking->ride->vehicle->plate_number }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- Trip Route & Details Box --}}
            <div class="rounded-xl border border-slate-200 p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Trip Route &amp; Details</h2>
                    <span class="badge-navy text-[11px]">Booking #{{ $booking->id }} &bull; Ride #{{ $booking->ride_id }}</span>
                </div>

                <div class="flex items-start gap-3">
                    <div class="flex flex-col items-center pt-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0B1E3D]"></span>
                        <span class="w-0.5 h-6 bg-slate-200 my-0.5"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    </div>
                    <div class="flex-1 min-w-0 space-y-2">
                        <div>
                            <div class="text-[11px] text-slate-400 font-semibold uppercase">Pickup Stop</div>
                            <div class="font-semibold text-[#0B1E3D] text-sm">{{ $booking->pickupPoint->name ?? $booking->ride->originPoint->name }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] text-slate-400 font-semibold uppercase">Campus Gate / Drop-off</div>
                            <div class="font-semibold text-[#0B1E3D] text-sm">{{ $booking->ride->destinationPoint->name }}</div>
                        </div>
                    </div>
                    <div class="text-right text-xs text-slate-600 shrink-0 space-y-1">
                        <div class="font-semibold text-[#0B1E3D]">{{ $booking->ride->departure_time->format('d M Y') }}</div>
                        <div>{{ $booking->ride->departure_time->format('h:i A') }}</div>
                        <div class="font-semibold text-slate-700">{{ $booking->distance_km }} km &bull; {{ $booking->seats_booked }} seat(s)</div>
                    </div>
                </div>
            </div>

            {{-- Fare Settlement Breakdown Table --}}
            <div class="rounded-xl border border-slate-200 overflow-hidden">
                <div class="bg-slate-50 px-5 py-3 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">Fare Settlement Breakdown</h2>
                    <span class="badge-emerald text-[11px] py-0.5 px-2">0% Profit Split</span>
                </div>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="px-5 py-3 text-slate-600">Total Ride Fuel &amp; Toll</td>
                            <td class="px-5 py-3 text-right font-semibold text-slate-800">৳{{ number_format((float) $ledger->total_fare, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 text-slate-600">Your Equal Share</td>
                            <td class="px-5 py-3 text-right font-semibold text-slate-800">৳{{ number_format((float) $booking->calculated_fare_share, 2) }}</td>
                        </tr>
                        @if($booking->loyalty_discount_amount > 0)
                            <tr class="text-emerald-700">
                                <td class="px-5 py-3">Loyalty Discount</td>
                                <td class="px-5 py-3 text-right font-semibold">&minus;৳{{ number_format((float) $booking->loyalty_discount_amount, 2) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="px-5 py-3 text-slate-600">Platform / Profit Fee</td>
                            <td class="px-5 py-3 text-right font-semibold text-emerald-700">৳0.00 (0% Profit)</td>
                        </tr>
                        <tr class="bg-slate-50/80">
                            <td class="px-5 py-3.5 font-bold text-[#0B1E3D] text-base">Total Paid</td>
                            <td class="px-5 py-3.5 text-right font-extrabold text-emerald-700 text-xl">৳{{ number_format((float) $ledger->individual_amount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 text-slate-600">Payment Method</td>
                            <td class="px-5 py-3 text-right font-semibold text-[#0B1E3D]">{{ $methodLabel }}</td>
                        </tr>
                        @if($ledger->sender_phone)
                            <tr>
                                <td class="px-5 py-3 text-slate-600">Sender Number</td>
                                <td class="px-5 py-3 text-right font-mono font-semibold text-slate-800">{{ $ledger->sender_phone }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="px-5 py-3 text-slate-600">Transaction ID / Reference</td>
                            <td class="px-5 py-3 text-right font-mono font-semibold text-slate-800">{{ $ledger->payment_reference ?: 'Manual Settlement' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Subtle Footer Note --}}
            <div class="pt-3 border-t border-dashed border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-slate-500">
                <span>Non-profit campus cost-sharing receipt &mdash; verified peer reimbursement.</span>
                <span>Settled by {{ $ledger->settledBy->name ?? $rider->name }}</span>
            </div>
        </div>
    </div>

    {{-- Action Buttons (hidden when printing) --}}
    <div class="mt-6 flex flex-wrap items-center justify-center gap-3 print:hidden">
        <button type="button" onclick="window.print()" class="btn-navy min-w-[180px]">
            <i class="bi bi-printer-fill text-amber-400"></i>
            <span>Print Receipt</span>
        </button>
        <a href="{{ route('bookings.index') }}" class="btn-outline-navy min-w-[180px]">
            <i class="bi bi-ticket-perforated-fill"></i>
            <span>Back to My Bookings</span>
        </a>
    </div>
</div>
@endsection
