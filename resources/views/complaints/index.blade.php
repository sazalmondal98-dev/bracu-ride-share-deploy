@extends('layouts.app')
@section('title', 'Report a User & My Complaints — Bracu Ride Share')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div>
        <h1 class="page-title flex items-center gap-2.5">
            <i class="bi bi-flag-fill text-rose-600"></i>
            <span>Report a Driver or Rider</span>
        </h1>
        <p class="text-[15px] text-slate-600 mt-1">Submit a report with a reason and description. Administrators review every case and notify you of the outcome.</p>
    </div>
    <a href="{{ route('safety.index') }}" class="btn-outline-navy shrink-0 self-start sm:self-center">
        <i class="bi bi-shield-check text-emerald-600"></i><span>Safety Center</span>
    </a>
</div>

@if($user->isWarned())
    <div class="mb-6 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 text-[15px]">
        <i class="bi bi-exclamation-triangle-fill text-amber-600 me-2"></i>
        <strong>Account Warning Notice:</strong> You currently have <strong>{{ $user->warning_count }}</strong> official warning(s) on your account.
        @if($user->status_reason)
            Latest reason: <em>{{ $user->status_reason }}</em>
        @endif
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    {{-- Submit Complaint Form --}}
    <div class="lg:col-span-5">
        <div class="card-surface p-6">
            <h2 class="section-title text-rose-700 flex items-center gap-2 mb-1">
                <i class="bi bi-exclamation-octagon"></i>
                <span>Submit a New Report</span>
            </h2>
            <p class="text-sm text-slate-500 mb-5">False or abusive reports may result in administrative action.</p>

            <form method="POST" action="{{ route('complaints.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="form-label-base">Driver or Rider to Report</label>
                    <select name="reported_user_id" class="form-select-base" required>
                        <option value="">-- Select Student / Driver --</option>
                        @foreach($reportableUsers as $target)
                            <option value="{{ $target->id }}" @selected(old('reported_user_id', $preselectedUserId) == $target->id)>
                                {{ $target->name }} ({{ $target->student_id }}) — {{ ucfirst($target->role) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label-base">Related Booking (Optional)</label>
                    <select name="booking_id" class="form-select-base">
                        <option value="">-- Not tied to a specific booking --</option>
                        @foreach($userBookings as $b)
                            <option value="{{ $b->id }}" @selected(old('booking_id', $preselectedBookingId) == $b->id)>
                                Booking #{{ $b->id }}: {{ $b->ride->originPoint->name }} &rarr; {{ $b->ride->destinationPoint->name }} ({{ $b->ride->departure_time->format('d M Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label-base">Reason</label>
                    <select name="reason" class="form-select-base" required>
                        <option value="">-- Select Reason --</option>
                        @foreach($reasons as $reason)
                            <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label-base">Detailed Description</label>
                    <textarea name="description" rows="4" class="form-input-base min-h-[110px]" required minlength="10"
                              placeholder="Describe what happened, including date, pickup point, and any relevant details...">{{ old('description') }}</textarea>
                </div>

                <button type="submit" class="btn-danger w-full">
                    <i class="bi bi-send-exclamation"></i><span>Submit Report to Admin</span>
                </button>
            </form>
        </div>
    </div>

    {{-- My Submitted Complaints & Account Notices --}}
    <div class="lg:col-span-7 space-y-6">
        <div class="card-surface p-6">
            <h2 class="section-title flex items-center gap-2 mb-4">
                <i class="bi bi-journal-text text-amber-500"></i>
                <span>My Submitted Reports ({{ $submittedComplaints->count() }})</span>
            </h2>
            <div class="space-y-4">
                @forelse($submittedComplaints as $complaint)
                    @php
                        $statusBadge = match ($complaint->status) {
                            'resolved' => 'badge-emerald',
                            'dismissed' => 'badge-slate',
                            default => 'badge-amber',
                        };
                    @endphp
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                            <div class="text-[15px]">
                                <strong class="text-[#0B1E3D]">Report #{{ $complaint->id }}</strong> against
                                <strong class="text-[#0B1E3D]">{{ $complaint->reportedUser?->name ?? 'User' }}</strong>
                                <span class="badge-slate ml-1">{{ $complaint->reason }}</span>
                            </div>
                            <span class="{{ $statusBadge }} uppercase">{{ $complaint->status }}</span>
                        </div>
                        <p class="text-[15px] text-slate-700 mb-2">{{ $complaint->description }}</p>
                        <div class="text-xs text-slate-500">
                            Submitted {{ $complaint->created_at->format('d M Y, h:i A') }}
                            @if($complaint->booking)
                                &bull; Booking #{{ $complaint->booking->id }}
                            @endif
                        </div>

                        @if($complaint->reviewed_at)
                            <div class="mt-3 p-3 rounded-xl bg-white border border-slate-200 text-sm">
                                <strong>Admin Outcome:</strong>
                                <span class="badge-navy uppercase ml-1">{{ $complaint->resolution_action }}</span>
                                <span class="text-slate-500 ml-1">({{ $complaint->reviewed_at->format('d M Y, h:i A') }})</span>
                                <div class="mt-1 text-slate-700">{{ $complaint->resolution_notes }}</div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="p-6 rounded-xl bg-slate-50 border border-slate-200 text-center text-sm text-slate-500">
                        You have not submitted any complaints.
                    </div>
                @endforelse
            </div>
        </div>

        @if($accountActions->isNotEmpty())
            <div class="card-surface p-6">
                <h3 class="section-title text-amber-700 flex items-center gap-2 mb-4">
                    <i class="bi bi-shield-exclamation"></i>
                    <span>Administrative Notices on Your Account</span>
                </h3>
                <div class="space-y-2.5">
                    @foreach($accountActions as $log)
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-sm">
                            <div class="flex justify-between items-center">
                                <span class="badge-navy uppercase">{{ str_replace('_', ' ', $log->action) }}</span>
                                <span class="text-slate-500 text-xs">{{ $log->acted_at->format('d M Y, h:i A') }}</span>
                            </div>
                            <div class="mt-1.5 text-slate-700">{{ $log->reason }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
