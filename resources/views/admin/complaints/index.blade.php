@extends('layouts.app')
@section('title', 'Complaint & Admin Action Management — Bracu Ride Share')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div>
        <h1 class="page-title flex items-center gap-2.5">
            <i class="bi bi-gavel text-rose-600"></i>
            <span>Complaint &amp; Admin Action Management</span>
        </h1>
        <p class="text-[15px] text-slate-600 mt-1">Review reported drivers/riders, warn/suspend/remove accounts, and audit every timestamped administrative action.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn-outline-navy shrink-0">
        <i class="bi bi-arrow-left"></i><span>Admin Dashboard</span>
    </a>
</div>

{{-- Summary Stats --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="card-surface p-5 text-center border-amber-300 bg-amber-50/30">
        <div class="text-sm font-medium text-amber-800">Pending Complaints</div>
        <div class="text-3xl font-bold text-amber-600 mt-1">{{ $stats['pending_complaints'] }}</div>
    </div>
    <div class="card-surface p-5 text-center">
        <div class="text-sm font-medium text-slate-500">Resolved Reports</div>
        <div class="text-3xl font-bold text-emerald-600 mt-1">{{ $stats['resolved_complaints'] }}</div>
    </div>
    <div class="card-surface p-5 text-center">
        <div class="text-sm font-medium text-slate-500">Moderated Accounts</div>
        <div class="text-3xl font-bold text-rose-600 mt-1">{{ $stats['moderated_accounts'] }}</div>
    </div>
    <div class="card-surface p-5 text-center">
        <div class="text-sm font-medium text-slate-500">Logged Admin Actions</div>
        <div class="text-3xl font-bold text-[#0B1E3D] mt-1">{{ $stats['total_actions_logged'] }}</div>
    </div>
</div>

{{-- Complaints Queue --}}
<div class="card-surface overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70">
        <div class="flex items-center gap-2 font-semibold text-[#0B1E3D]">
            <i class="bi bi-flag-fill text-rose-600"></i>
            <span>User Reports Queue ({{ $complaints->count() }})</span>
        </div>
        <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 gap-1">
            @foreach(['all' => 'All', 'pending' => 'Pending', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'] as $key => $label)
                <a href="{{ route('admin.complaints.index', ['status' => $key]) }}"
                   class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ $statusFilter === $key ? 'bg-[#0B1E3D] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="p-6 space-y-4">
        @forelse($complaints as $complaint)
            @php
                $target = $complaint->reportedUser;
                $statusBadge = match ($complaint->status) {
                    'resolved' => 'badge-emerald',
                    'dismissed' => 'badge-slate',
                    default => 'badge-amber',
                };
                $accountBadge = match ($target?->account_status) {
                    'warned' => 'badge-amber',
                    'suspended' => 'badge-rose',
                    'removed' => 'badge-navy',
                    default => 'badge-emerald',
                };
            @endphp
            <div class="rounded-2xl border p-5 {{ $complaint->status === 'pending' ? 'bg-amber-50/30 border-amber-200' : 'bg-white border-slate-200' }}">
                <div class="flex flex-col md:flex-row md:items-start justify-between gap-3 mb-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge-navy">Report #{{ $complaint->id }}</span>
                            <span class="{{ $statusBadge }} uppercase">{{ $complaint->status }}</span>
                            <strong class="text-rose-700 text-base">{{ $complaint->reason }}</strong>
                        </div>
                        <div class="text-sm text-slate-500 mt-1.5">
                            Filed by <strong class="text-slate-800">{{ $complaint->reporter?->name }}</strong> ({{ $complaint->reporter?->student_id }}, {{ ucfirst($complaint->reporter?->role ?? '') }})
                            on {{ $complaint->created_at->format('d M Y, h:i A') }}
                            @if($complaint->booking)
                                &bull; Linked to Booking #{{ $complaint->booking->id }} ({{ $complaint->booking->ride->originPoint->name }} &rarr; {{ $complaint->booking->ride->destinationPoint->name }})
                            @endif
                        </div>
                    </div>
                    @if($target)
                        <div class="md:text-right text-sm space-y-1">
                            <div>Reported: <strong class="text-[#0B1E3D]">{{ $target->name }}</strong> (<code>{{ $target->student_id }}</code> &bull; {{ ucfirst($target->role) }})</div>
                            <div class="flex md:justify-end gap-1.5">
                                <span class="{{ $accountBadge }} uppercase">{{ $target->account_status }}</span>
                                <span class="badge-slate">Warnings: {{ $target->warning_count }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="p-4 rounded-xl bg-white border border-slate-200 text-[15px] text-slate-700 mb-4">
                    {{ $complaint->description }}
                </div>

                @if($complaint->status === 'pending' && $target)
                    <form method="POST" action="{{ route('admin.complaints.action', $complaint) }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                        @csrf
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Admin Decision</label>
                            <select name="action" class="form-select-base min-h-[40px] py-1.5 text-sm complaint-action-select" required>
                                <option value="warn">Warn Account</option>
                                <option value="suspend">Suspend Account</option>
                                <option value="remove">Remove Account</option>
                                <option value="dismiss">Dismiss Report</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Suspend Days</label>
                            <input type="number" name="suspend_days" min="1" max="365" value="7" class="form-input-base min-h-[40px] py-1.5 text-sm" placeholder="7">
                        </div>
                        <div class="md:col-span-5">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Reason / Outcome Notes (Sent &amp; Logged)</label>
                            <input type="text" name="resolution_notes" class="form-input-base min-h-[40px] py-1.5 text-sm" required minlength="5"
                                   placeholder="Explain the review finding and action taken...">
                        </div>
                        <div class="md:col-span-2">
                            <button type="submit" class="btn-danger w-full min-h-[40px] py-1.5 text-sm whitespace-nowrap">Execute &amp; Log</button>
                        </div>
                    </form>
                @elseif($complaint->reviewed_at)
                    <div class="text-sm text-slate-600 flex items-center gap-1.5">
                        <i class="bi bi-check-circle-fill text-emerald-600"></i>
                        <span>
                            Action: <strong class="uppercase text-[#0B1E3D]">{{ $complaint->resolution_action }}</strong>
                            by <strong>{{ $complaint->reviewer?->name ?? 'Admin' }}</strong>
                            at {{ $complaint->reviewed_at->format('d M Y, h:i A') }}
                            — <em>{{ $complaint->resolution_notes }}</em>
                        </span>
                    </div>
                @endif
            </div>
        @empty
            <div class="py-10 text-center text-slate-500">No complaints matching this filter.</div>
        @endforelse
    </div>
</div>

{{-- Moderated Accounts --}}
@if($moderatedUsers->isNotEmpty())
<div class="card-surface overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2 font-semibold text-[#0B1E3D]">
        <i class="bi bi-person-slash text-rose-600"></i>
        <span>Warned, Suspended &amp; Removed Accounts</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-[15px]">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-3.5">User</th>
                    <th class="px-6 py-3.5">Role</th>
                    <th class="px-6 py-3.5">Status</th>
                    <th class="px-6 py-3.5">Warnings</th>
                    <th class="px-6 py-3.5">Reason / Expiry</th>
                    <th class="px-6 py-3.5">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($moderatedUsers as $mUser)
                    <tr>
                        <td class="px-6 py-4"><strong>{{ $mUser->name }}</strong> (<code>{{ $mUser->student_id }}</code>)</td>
                        <td class="px-6 py-4 capitalize">{{ $mUser->role }}</td>
                        <td class="px-6 py-4"><span class="badge-navy uppercase">{{ $mUser->account_status }}</span></td>
                        <td class="px-6 py-4">{{ $mUser->warning_count }}</td>
                        <td class="px-6 py-4 text-sm">
                            {{ $mUser->status_reason ?? '—' }}
                            @if($mUser->suspended_until)
                                <div class="text-xs text-slate-500">Until {{ $mUser->suspended_until->format('d M Y, h:i A') }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if(in_array($mUser->account_status, ['suspended', 'warned'], true))
                                <form method="POST" action="{{ route('admin.users.reinstate', $mUser) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="text" name="reason" class="form-input-base min-h-[38px] py-1 text-sm w-44" placeholder="Reinstate note..." required>
                                    <button class="inline-flex items-center justify-center min-h-[38px] px-3.5 py-1 text-sm font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg cursor-pointer">Reinstate</button>
                                </form>
                            @elseif($mUser->account_status === 'removed')
                                <span class="text-sm text-slate-400">Permanently removed</span>
                            @else
                                <span class="badge-emerald">Active</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Immutable Admin Action Audit Log --}}
<div class="card-surface overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center gap-2 font-semibold text-[#0B1E3D]">
        <i class="bi bi-clipboard2-check-fill text-[#0B1E3D]"></i>
        <span>Administrative Action Audit Log (Timestamped)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-6 py-3.5">Timestamp</th>
                    <th class="px-6 py-3.5">Responsible Admin</th>
                    <th class="px-6 py-3.5">Action</th>
                    <th class="px-6 py-3.5">Affected User</th>
                    <th class="px-6 py-3.5">Complaint</th>
                    <th class="px-6 py-3.5">Reason / Notes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($actionLogs as $log)
                    @php
                        $actBadge = match ($log->action) {
                            'warn' => 'badge-amber',
                            'suspend', 'reject_driver' => 'badge-rose',
                            'remove' => 'badge-navy',
                            'approve_driver', 'reinstate' => 'badge-emerald',
                            default => 'badge-slate',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-6 py-3.5 whitespace-nowrap text-slate-600">{{ $log->acted_at->format('d M Y, h:i:s A') }}</td>
                        <td class="px-6 py-3.5 font-semibold text-[#0B1E3D]">{{ $log->admin?->name ?? 'Admin' }}</td>
                        <td class="px-6 py-3.5"><span class="{{ $actBadge }} uppercase">{{ str_replace('_', ' ', $log->action) }}</span></td>
                        <td class="px-6 py-3.5">{{ $log->target_user_name }} @if($log->target_user_student_id) (<code>{{ $log->target_user_student_id }}</code>) @endif</td>
                        <td class="px-6 py-3.5">{{ $log->complaint_id ? '#' . $log->complaint_id : '—' }}</td>
                        <td class="px-6 py-3.5 text-slate-700">{{ $log->reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-slate-500">No administrative actions logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
