@extends('layouts.app')
@section('title', 'Fare Ledger — Bracu Ride Share')

@section('content')
<div class="flex flex-wrap items-center gap-2 mb-5 pb-3 border-b border-slate-200">
    <a href="{{ route('bookings.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-ticket-perforated-fill text-slate-400 me-1.5"></i>My Bookings
    </a>
    <a href="{{ route('fare-ledger.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#0B1E3D] text-white shadow-2xs">
        <i class="bi bi-receipt text-amber-400 me-1.5"></i>Monthly Fare Ledger
    </a>
    <a href="{{ route('calculator.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1E3D] transition">
        <i class="bi bi-calculator text-slate-400 me-1.5"></i>Fare Estimator
    </a>
</div>

<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
    <div>
        <h1 class="page-title">Monthly Fare Ledger</h1>
        <p class="text-[15px] text-slate-600 mt-1">Completed rides only. Settlements are recorded manually; no wallet payment is processed.</p>
    </div>
    <form method="GET" action="{{ route('fare-ledger.index') }}" class="flex items-end gap-2.5">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Month</label>
            <input type="month" name="month" class="form-input-base min-h-[40px] py-1.5 text-sm" value="{{ $month }}" required>
        </div>
        <button class="btn-sm-navy min-h-[40px]">View</button>
    </form>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
    <div class="card-surface p-6">
        <div class="text-sm font-medium text-slate-500">{{ $role === 'driver' ? 'Total amount earned' : 'Total amount spent' }}</div>
        <div class="text-3xl font-bold text-[#0B1E3D] mt-1">৳{{ number_format($summary['total'], 2) }}</div>
    </div>
    <div class="card-surface p-6">
        <div class="text-sm font-medium text-slate-500">{{ $role === 'driver' ? 'Total amount received' : 'Total amount settled' }}</div>
        <div class="text-3xl font-bold text-emerald-600 mt-1">৳{{ number_format($summary['settled'], 2) }}</div>
    </div>
    <div class="card-surface p-6">
        <div class="text-sm font-medium text-slate-500">Outstanding amounts</div>
        <div class="text-3xl font-bold text-amber-600 mt-1">৳{{ number_format($summary['outstanding'], 2) }}</div>
    </div>
</div>

<div class="card-surface overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 font-semibold text-[#0B1E3D]">
        Transactions for {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-[15px]">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-4">Ride</th>
                    <th class="px-6 py-4">{{ $role === 'driver' ? 'Rider' : 'Driver' }}</th>
                    <th class="px-6 py-4">Amount</th>
                    <th class="px-6 py-4">Who owes whom</th>
                    <th class="px-6 py-4">Payment</th>
                    <th class="px-6 py-4">{{ $role === 'driver' ? 'Action' : 'Pay / Status' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($entries as $entry)
                    @php $otherParty = $role === 'driver' ? $entry->rider : $entry->driver; @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-[#0B1E3D]">{{ $entry->ride->originPoint->name }} to {{ $entry->ride->destinationPoint->name }}</div>
                            <div class="text-xs text-slate-500">Ride #{{ $entry->ride_id }} &middot; {{ $entry->created_at->format('d M Y') }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-900">{{ $otherParty->name }}</div>
                            @if($otherParty->paymentMethod)
                                <div class="text-xs text-slate-500">Preferred: {{ ucfirst(str_replace('_', ' ', $otherParty->paymentMethod->method)) }}@if($otherParty->paymentMethod->wallet_identifier) &middot; {{ $otherParty->paymentMethod->wallet_identifier }}@endif</div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-semibold text-[#0B1E3D]">৳{{ number_format($entry->individual_amount, 2) }}</div>
                            <div class="text-xs text-slate-500">Ride total ৳{{ number_format($entry->total_fare, 2) }}</div>
                        </td>
                        <td class="px-6 py-4 text-slate-700">{{ $entry->rider->name }} owes {{ $entry->driver->name }}</td>
                        <td class="px-6 py-4">
                            @php
                                $driverPref = $entry->driver->paymentMethod?->method;
                                $methodLabel = match($entry->payment_method) {
                                    'bkash' => 'bKash',
                                    'nagad' => 'Nagad',
                                    'cash', 'cash_on_hand' => 'Cash',
                                    default => ucfirst((string) $entry->payment_method),
                                };
                            @endphp
                            @if($entry->payment_status === 'settled')
                                <span class="badge-emerald">{{ $role === 'driver' ? 'Received' : 'Paid' }} &check;</span>
                                <div class="text-xs text-slate-500 mt-1">{{ $methodLabel }} &middot; {{ $entry->settled_at->format('d M Y H:i') }}</div>
                                <div class="text-xs text-slate-400">Marked by {{ $entry->settledBy->name ?? 'account no longer available' }}</div>
                            @else
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($role === 'driver' && $driverPref === 'cash_on_hand')
                                        <span class="badge-slate"><i class="bi bi-cash-stack"></i> Cash on Hand</span>
                                    @endif
                                    <span class="badge-amber">Pending Payment</span>
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($entry->payment_status === 'pending')
                                @if($role === 'driver')
                                    @if($driverPref === 'cash_on_hand')
                                        <form method="POST" action="{{ route('fare-ledger.settle', $entry) }}" onsubmit="return confirm('Mark this cash reimbursement as received?')">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="payment_method" value="cash">
                                            <button type="submit" class="inline-flex items-center gap-1.5 min-h-[36px] px-3.5 py-1.5 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg cursor-pointer whitespace-nowrap">
                                                <i class="bi bi-check2-circle"></i> Mark as Received
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs font-medium text-slate-500">Awaiting rider payment</span>
                                    @endif
                                @else
                                    <a href="{{ route('bookings.pay', $entry->booking_id) }}"
                                       class="inline-flex items-center gap-1.5 min-h-[36px] px-4 py-1.5 text-sm font-semibold text-white bg-[#0B1E3D] hover:bg-[#163668] rounded-full shadow-2xs transition whitespace-nowrap">
                                        <i class="bi bi-wallet2 text-amber-400"></i>
                                        <span>Pay Fare</span>
                                    </a>
                                @endif
                            @else
                                <a href="{{ route('bookings.receipt', $entry->booking_id) }}"
                                   class="inline-flex items-center gap-1.5 min-h-[36px] px-3.5 py-1.5 text-xs font-semibold text-[#0B1E3D] bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-full transition whitespace-nowrap">
                                    <i class="bi bi-receipt"></i>
                                    <span>View Receipt</span>
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-slate-500">No fare transactions for this month.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
