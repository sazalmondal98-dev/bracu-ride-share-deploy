@extends('layouts.app')
@section('title', 'Notification Center — Bracu Ride Share')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="page-title flex items-center gap-2.5">
            <i class="bi bi-bell-fill text-amber-500"></i>
            <span>In-System Notifications</span>
        </h1>
        <p class="text-[15px] text-slate-600 mt-1">Live disappearing notifications for requests, acceptances, declines, cancellations, ride changes, and departure reminders.</p>
    </div>
    <div class="flex flex-wrap gap-2.5">
        <form method="POST" action="{{ route('notifications.reminders.check') }}">
            @csrf
            <button class="btn-outline-navy"><i class="bi bi-alarm"></i><span>Check Departure Reminders</span></button>
        </form>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read') }}">
                @csrf
                <button class="btn-navy"><i class="bi bi-check2-all"></i><span>Mark All Read ({{ $unreadCount }})</span></button>
            </form>
        @endif
    </div>
</div>

{{-- Category Filter Pills --}}
<div class="card-surface p-4 mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('notifications.index') }}" class="px-3.5 py-1.5 rounded-xl text-sm font-medium transition-colors {{ !$category ? 'bg-[#0B1E3D] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">All Active</a>
            @foreach($categories as $key => $label)
                <a href="{{ route('notifications.index', ['category' => $key, 'show_expired' => $showExpired ? 1 : null]) }}"
                   class="px-3.5 py-1.5 rounded-xl text-sm font-medium transition-colors {{ $category === $key ? 'bg-[#0B1E3D] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <a href="{{ route('notifications.index', ['category' => $category, 'show_expired' => $showExpired ? null : 1]) }}" class="text-sm font-semibold text-[#0B1E3D] hover:text-amber-600">
            {{ $showExpired ? 'Hide Expired Notifications' : 'Show Expired History' }}
        </a>
    </div>
</div>

{{-- Notifications Feed --}}
<div class="card-surface overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
        <span class="font-semibold text-[#0B1E3D] flex items-center gap-2">
            <i class="bi bi-inbox-fill text-amber-500"></i>Notifications ({{ $notifications->count() }})
        </span>
        <span class="text-xs text-slate-500">Disappearing alerts auto-dismiss after their countdown &amp; auto-expire when stale</span>
    </div>

    <div class="divide-y divide-slate-200">
        @forelse($notifications as $n)
            @php
                $badgeClass = match ($n->type) {
                    'success' => 'badge-emerald',
                    'warning' => 'badge-amber',
                    'danger' => 'badge-rose',
                    default => 'badge-navy',
                };
                $isExpired = $n->expires_at && $n->expires_at->isPast();
            @endphp
            <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4 {{ $n->is_read ? 'bg-white' : 'bg-amber-50/30' }}">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="{{ $badgeClass }}">{{ $n->category_label }}</span>
                        @if(!$n->is_read)
                            <span class="badge-rose">Unread</span>
                        @endif
                        @if($n->is_disappearing)
                            <span class="badge-slate"><i class="bi bi-hourglass-split"></i> Disappearing ({{ $n->auto_dismiss_seconds }}s)</span>
                        @endif
                        @if($isExpired)
                            <span class="badge-slate">Expired</span>
                        @endif
                        <strong class="text-[#0B1E3D] text-base">{{ $n->title }}</strong>
                    </div>
                    <p class="text-[15px] text-slate-700 mb-1.5">{{ $n->message }}</p>
                    <div class="text-xs text-slate-500">
                        <i class="bi bi-clock me-1"></i>{{ $n->created_at->format('d M Y, h:i A') }} ({{ $n->created_at->diffForHumans() }})
                        @if($n->expires_at && !$isExpired)
                            &bull; Auto-expires {{ $n->expires_at->diffForHumans() }}
                        @endif
                    </div>
                </div>
                @if(!$n->is_read)
                    <form method="POST" action="{{ route('notifications.mark-read', $n) }}" class="shrink-0">
                        @csrf
                        <button class="inline-flex items-center justify-center min-h-[38px] px-3.5 py-1.5 text-sm font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg cursor-pointer">Mark Read</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="p-10 text-center text-slate-500">
                <i class="bi bi-bell-slash text-3xl block mb-2 text-slate-400"></i>
                <span>No notifications in this view.</span>
            </div>
        @endforelse
    </div>
</div>
@endsection
