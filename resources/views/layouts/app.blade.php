<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bracu Ride Share')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/theme/bracu-crest.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-[#F8FAFC] text-slate-900">

{{-- Sticky Top Navbar --}}
<header class="sticky top-0 z-40 bg-[#0B1E3D] text-white shadow-md border-b border-white/10 print:hidden">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-[72px] gap-4">
            {{-- Brand Logo --}}
            <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0 group">
                <img src="{{ asset('images/theme/bracu-crest.svg') }}" alt="BRACU Ride Share Crest" class="w-9 h-9 rounded-lg bg-white/10 p-1">
                <div class="flex flex-col">
                    <span class="text-lg font-bold tracking-tight text-white group-hover:text-amber-300 transition-colors">Bracu Ride Share</span>
                    <span class="text-[11px] font-medium text-amber-400/90 leading-none hidden sm:block">Non-Profit Campus Carpool</span>
                </div>
            </a>

            @auth
                @php
                    $authUser = auth()->user();
                    app(\App\Services\NotificationService::class)->dispatchDepartureRemindersForUser($authUser);
                    $notifications = $authUser->systemNotifications()->active()->take(6)->get();
                    $unreadCount = $authUser->systemNotifications()->active()->where('is_read', false)->count();
                    $disappearingToasts = $authUser->systemNotifications()->pendingToasts()->take(4)->get();
                    $pendingComplaintsNavCount = $authUser->isAdmin()
                        ? \App\Models\Complaint::where('status', 'pending')->count()
                        : 0;
                    $navLinkClass = fn (bool $active) => $active
                        ? 'inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-[15px] font-semibold bg-white/15 text-amber-300 transition-colors whitespace-nowrap'
                        : 'inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-[15px] font-medium text-slate-200 hover:text-white hover:bg-white/10 transition-colors whitespace-nowrap';
                @endphp

                {{-- Desktop Navigation --}}
                <nav class="hidden lg:flex items-center gap-1 flex-1 justify-center">
                    <a href="{{ route('dashboard') }}" class="{{ $navLinkClass(request()->routeIs('dashboard', 'rider.dashboard', 'driver.dashboard', 'admin.dashboard')) }}">
                        <i class="bi bi-grid-1x2-fill text-sm"></i>
                        <span>Dashboard</span>
                    </a>

                    @if($authUser->isAdmin())
                        <a href="{{ route('admin.analytics.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.analytics.*')) }}">
                            <i class="bi bi-bar-chart-line-fill text-sm"></i>
                            <span>Analytics</span>
                        </a>
                        <a href="{{ route('admin.complaints.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.complaints.*')) }}">
                            <i class="bi bi-flag-fill text-sm"></i>
                            <span>Complaints</span>
                            @if($pendingComplaintsNavCount > 0)
                                <span class="px-2 py-0.5 text-xs font-bold bg-rose-500 text-white rounded-full">{{ $pendingComplaintsNavCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('admin.dashboard') }}#areas-routes" class="{{ $navLinkClass(false) }}">
                            <i class="bi bi-geo-alt-fill text-sm"></i>
                            <span>Areas &amp; Routes</span>
                        </a>
                    @elseif($authUser->isDriver() && !$authUser->isApprovedDriver())
                        <a href="{{ route('profile.edit') }}" class="{{ $navLinkClass(request()->routeIs('profile.*')) }}">
                            <i class="bi bi-person-gear text-sm"></i>
                            <span>Profile &amp; Vehicle</span>
                        </a>
                        <a href="{{ route('safety.index') }}" class="{{ $navLinkClass(request()->routeIs('safety.*')) }}">
                            <i class="bi bi-shield-check text-sm"></i>
                            <span>Safety</span>
                        </a>
                    @elseif($authUser->isApprovedDriver())
                        <a href="{{ route('rides.index') }}" class="{{ $navLinkClass(request()->routeIs('rides.index', 'rides.edit')) }}">
                            <i class="bi bi-car-front-fill text-sm"></i>
                            <span>My Rides</span>
                        </a>
                        <a href="{{ route('rides.create') }}" class="{{ $navLinkClass(request()->routeIs('rides.create')) }}">
                            <i class="bi bi-plus-circle-fill text-sm"></i>
                            <span>Offer Ride</span>
                        </a>
                        <a href="{{ route('bookings.index') }}" class="{{ $navLinkClass(request()->routeIs('bookings.*')) }}">
                            <i class="bi bi-ticket-perforated-fill text-sm"></i>
                            <span>Bookings</span>
                        </a>
                        <a href="{{ route('buddies.index') }}" class="{{ $navLinkClass(request()->routeIs('buddies.*')) }}">
                            <i class="bi bi-people-fill text-sm"></i>
                            <span>Buddies &amp; Squads</span>
                        </a>
                    @else
                        <a href="{{ route('ride-search.index') }}" class="{{ $navLinkClass(request()->routeIs('ride-search.*', 'rides.index')) }}">
                            <i class="bi bi-search text-sm"></i>
                            <span>Search Rides</span>
                        </a>
                        <a href="{{ route('ride-matching.index') }}" class="{{ $navLinkClass(request()->routeIs('ride-matching.*')) }}">
                            <i class="bi bi-stars text-sm"></i>
                            <span>Smart Match</span>
                        </a>
                        <a href="{{ route('favorite-routes.index') }}" class="{{ $navLinkClass(request()->routeIs('favorite-routes.*')) }}">
                            <i class="bi bi-bookmark-star-fill text-sm"></i>
                            <span>Favorite Routes</span>
                        </a>
                        <a href="{{ route('buddies.index') }}" class="{{ $navLinkClass(request()->routeIs('buddies.*')) }}">
                            <i class="bi bi-people-fill text-sm"></i>
                            <span>Buddies &amp; Squads</span>
                        </a>
                    @endif
                </nav>

                {{-- Right Actions: Notifications + Profile Dropdown + Mobile Menu Button --}}
                <div class="flex items-center gap-2 sm:gap-3">
                    {{-- Notifications Dropdown --}}
                    <div class="relative" data-dropdown>
                        <button type="button" data-dropdown-toggle class="relative inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white transition-colors cursor-pointer" title="In-System Notifications">
                            <i class="bi bi-bell-fill text-lg"></i>
                            @if($unreadCount > 0)
                                <span id="navUnreadBadge" class="absolute -top-1 -right-1 min-w-[20px] h-5 px-1.5 flex items-center justify-center text-[11px] font-bold bg-amber-400 text-[#0B1E3D] rounded-full shadow">
                                    {{ $unreadCount }}
                                </span>
                            @endif
                        </button>
                        <div data-dropdown-menu class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white text-slate-900 rounded-2xl shadow-xl border border-slate-200 overflow-hidden z-50">
                            <div class="flex items-center justify-between px-4 py-3 bg-slate-50 border-b border-slate-200">
                                <span class="font-semibold text-sm text-[#0B1E3D]">Notifications</span>
                                <div class="flex items-center gap-3">
                                    @if($unreadCount > 0)
                                        <form method="POST" action="{{ route('notifications.read') }}">
                                            @csrf
                                            <button class="text-xs font-semibold text-[#0F2942] hover:text-amber-600 cursor-pointer">Mark all read</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-amber-600 hover:underline">View all</a>
                                </div>
                            </div>
                            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                @forelse($notifications as $n)
                                    <div class="p-3.5 {{ $n->is_read ? 'opacity-75' : 'bg-amber-50/40' }}">
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <span class="font-semibold text-sm text-slate-900">{{ $n->title }}</span>
                                            <span class="badge-slate text-[11px]">{{ $n->category_label }}</span>
                                        </div>
                                        <p class="text-xs text-slate-600 leading-relaxed">{{ $n->message }}</p>
                                        <div class="text-[11px] text-slate-400 mt-1">{{ $n->created_at->diffForHumans() }}</div>
                                    </div>
                                @empty
                                    <div class="p-6 text-center text-sm text-slate-500">No active notifications right now.</div>
                                @endforelse
                            </div>
                            <div class="p-3 bg-slate-50 border-t border-slate-200">
                                <a href="{{ route('notifications.index') }}" class="btn-sm-navy w-full text-center">Open Notification Center</a>
                            </div>
                        </div>
                    </div>

                    {{-- User Profile & More Dropdown --}}
                    <div class="relative hidden sm:block" data-dropdown>
                        <button type="button" data-dropdown-toggle class="inline-flex items-center gap-2.5 pl-2 pr-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white transition-colors cursor-pointer">
                            <span class="w-8 h-8 rounded-lg bg-amber-400 text-[#0B1E3D] font-bold text-sm flex items-center justify-center">
                                {{ strtoupper(substr($authUser->name, 0, 1)) }}
                            </span>
                            <div class="text-left leading-tight hidden md:block">
                                <div class="text-sm font-semibold text-white max-w-[120px] truncate">{{ $authUser->name }}</div>
                                <div class="text-[11px] font-medium uppercase tracking-wider text-amber-300">{{ $authUser->role }}</div>
                            </div>
                            <i class="bi bi-chevron-down text-xs text-slate-300"></i>
                        </button>
                        <div data-dropdown-menu class="hidden absolute right-0 mt-2 w-60 bg-white text-slate-900 rounded-2xl shadow-xl border border-slate-200 overflow-hidden z-50">
                            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
                                <div class="font-semibold text-sm text-[#0B1E3D] truncate">{{ $authUser->name }}</div>
                                <div class="text-xs text-slate-500 truncate">{{ $authUser->email }}</div>
                            </div>
                            <div class="py-1.5">
                                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                    <i class="bi bi-person-gear text-slate-500"></i> Profile &amp; Preferences
                                </a>
                                @if(!$authUser->isAdmin())
                                    <a href="{{ route('bookings.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                        <i class="bi bi-ticket-perforated text-slate-500"></i> My Bookings
                                    </a>
                                    <a href="{{ route('rides.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                        <i class="bi bi-car-front text-slate-500"></i> Browse All Rides
                                    </a>
                                    <a href="{{ route('fare-ledger.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                        <i class="bi bi-receipt text-slate-500"></i> Fare Ledger
                                    </a>
                                    <a href="{{ route('calculator.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                        <i class="bi bi-calculator text-slate-500"></i> Fare Estimator
                                    </a>
                                    <a href="{{ route('trust.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                        <i class="bi bi-patch-check text-slate-500"></i> Trust &amp; Loyalty
                                    </a>
                                    <a href="{{ route('safety.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                        <i class="bi bi-shield-check text-emerald-600"></i> Safety Center
                                    </a>
                                    <a href="{{ route('complaints.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                        <i class="bi bi-flag text-rose-600"></i> Report an Issue
                                    </a>
                                @endif
                            </div>
                            <div class="border-t border-slate-200 p-2">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="w-full flex items-center justify-center gap-2 px-3 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50 rounded-xl transition-colors cursor-pointer">
                                        <i class="bi bi-box-arrow-right"></i> Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Mobile Menu Toggle --}}
                    <button type="button" id="mobileMenuBtn" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white cursor-pointer" aria-label="Toggle Menu">
                        <i class="bi bi-list text-2xl"></i>
                    </button>
                </div>
            @else
                <div class="flex items-center gap-3">
                    <a href="{{ route('login') }}" class="px-4 py-2 text-[15px] font-medium text-slate-200 hover:text-white transition-colors">Login</a>
                    <a href="{{ route('register') }}" class="px-4 py-2 text-[15px] font-semibold bg-amber-400 hover:bg-amber-500 text-[#0B1E3D] rounded-xl shadow-sm transition-colors">Register</a>
                </div>
            @endauth
        </div>

        {{-- Mobile Navigation Drawer --}}
        @auth
            <div id="mobileMenu" class="hidden lg:hidden pb-4 pt-2 border-t border-white/10 space-y-1">
                <a href="{{ route('dashboard') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-white hover:bg-white/10">Dashboard</a>
                @if($authUser->isAdmin())
                    <a href="{{ route('admin.analytics.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Analytics &amp; Reports</a>
                    <a href="{{ route('admin.complaints.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Complaints ({{ $pendingComplaintsNavCount }})</a>
                @elseif($authUser->isDriver() && !$authUser->isApprovedDriver())
                    <a href="{{ route('profile.edit') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Profile &amp; Vehicle</a>
                    <a href="{{ route('safety.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Safety Center</a>
                @elseif($authUser->isApprovedDriver())
                    <a href="{{ route('rides.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">My Rides</a>
                    <a href="{{ route('rides.create') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Offer Ride</a>
                    <a href="{{ route('bookings.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Bookings</a>
                    <a href="{{ route('buddies.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Buddies &amp; Squads</a>
                    <a href="{{ route('fare-ledger.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Fare Ledger</a>
                    <a href="{{ route('safety.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Safety Center</a>
                    <a href="{{ route('trust.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Trust &amp; Loyalty</a>
                    <a href="{{ route('profile.edit') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Profile</a>
                @else
                    <a href="{{ route('ride-search.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Search Rides</a>
                    <a href="{{ route('ride-matching.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Smart Match</a>
                    <a href="{{ route('favorite-routes.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Favorite Routes</a>
                    <a href="{{ route('buddies.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Buddies &amp; Squads</a>
                    <a href="{{ route('bookings.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Bookings</a>
                    <a href="{{ route('fare-ledger.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Fare Ledger</a>
                    <a href="{{ route('calculator.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Fare Estimator</a>
                    <a href="{{ route('safety.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Safety Center</a>
                    <a href="{{ route('trust.index') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Trust &amp; Loyalty</a>
                    <a href="{{ route('profile.edit') }}" class="block px-3.5 py-2.5 rounded-xl text-[15px] font-medium text-slate-200 hover:bg-white/10">Profile</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-white/10">
                    @csrf
                    <button class="w-full text-left px-3.5 py-2.5 rounded-xl text-[15px] font-semibold text-amber-300 hover:bg-white/10 cursor-pointer">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout ({{ $authUser->name }})
                    </button>
                </form>
            </div>
        @endauth
    </div>
</header>

{{-- Module 2 Feature 5: Disappearing Notification Toast Stack --}}
@auth
    <div id="disappearingToastStack" class="disappearing-toast-stack print:hidden" aria-live="polite" aria-atomic="true">
        @foreach($disappearingToasts as $toast)
            @php
                $toastColor = match ($toast->type) {
                    'success' => 'toast-success',
                    'warning' => 'toast-warning',
                    'danger' => 'toast-danger',
                    default => 'toast-info',
                };
            @endphp
            <div class="disappearing-toast {{ $toastColor }}"
                 data-notification-id="{{ $toast->id }}"
                 data-dismiss-url="{{ route('notifications.dismiss', $toast) }}"
                 data-duration="{{ $toast->auto_dismiss_seconds }}">
                <div class="p-4 text-slate-900">
                    <div class="flex justify-between items-start gap-2 mb-1">
                        <div class="flex items-center flex-wrap gap-1.5">
                            <span class="badge-slate text-[11px]">{{ $toast->category_label }}</span>
                            <strong class="text-sm font-semibold text-[#0B1E3D]">{{ $toast->title }}</strong>
                        </div>
                        <button type="button" class="toast-close-btn text-slate-400 hover:text-slate-700 cursor-pointer" aria-label="Dismiss">
                            <i class="bi bi-x-lg text-sm"></i>
                        </button>
                    </div>
                    <div class="text-sm text-slate-600">{{ $toast->message }}</div>
                    <div class="flex justify-between items-center mt-2 text-xs text-slate-400">
                        <span>{{ $toast->created_at->diffForHumans() }}</span>
                        <span><i class="bi bi-hourglass-split me-1"></i>Disappears in <span class="toast-seconds">{{ $toast->auto_dismiss_seconds }}</span>s</span>
                    </div>
                </div>
                <div class="disappearing-toast-progress">
                    <div class="disappearing-toast-bar"></div>
                </div>
            </div>
        @endforeach
    </div>
@endauth

@auth
<div class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 flex gap-8 items-start print:block print:p-0 print:max-w-none">
    @php
        $sideLinkClass = fn (bool $active) => $active
            ? 'flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl text-sm font-semibold bg-[#0B1E3D] text-white shadow-xs transition'
            : 'flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-[#0B1E3D] transition';
        $sideIconClass = fn (bool $active) => $active ? 'text-amber-400' : 'text-slate-400';
    @endphp
    <aside class="hidden lg:block w-64 shrink-0 sticky top-[96px] print:hidden">
        <div class="card-surface p-4 space-y-5">
            <div class="px-2 pb-3 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Workspace</div>
                    <div class="text-sm font-bold text-[#0B1E3D]">{{ $authUser->isAdmin() ? 'Administrator' : ($authUser->isDriver() ? 'Driver Portal' : 'Rider Portal') }}</div>
                </div>
                <span class="badge-amber text-[11px] uppercase">{{ $authUser->role }}</span>
            </div>

            @if($authUser->isAdmin())
                <div class="space-y-1">
                    <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Moderation &amp; Trust</div>
                    <a href="{{ route('admin.dashboard') }}" class="{{ $sideLinkClass(request()->routeIs('admin.dashboard', 'dashboard')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-grid-1x2-fill {{ $sideIconClass(request()->routeIs('admin.dashboard', 'dashboard')) }}"></i> Dashboard</span>
                    </a>
                    <a href="{{ route('admin.dashboard') }}#pending-drivers" class="{{ $sideLinkClass(false) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-person-check-fill text-amber-500"></i> Pending Drivers</span>
                    </a>
                    <a href="{{ route('admin.complaints.index') }}" class="{{ $sideLinkClass(request()->routeIs('admin.complaints.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-flag-fill {{ $sideIconClass(request()->routeIs('admin.complaints.*')) }}"></i> Complaints</span>
                        @if($pendingComplaintsNavCount > 0)
                            <span class="px-2 py-0.5 text-[11px] font-bold bg-rose-500 text-white rounded-full">{{ $pendingComplaintsNavCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.dashboard') }}#flagged-ratings" class="{{ $sideLinkClass(false) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-shield-exclamation text-rose-500"></i> Flagged Ratings</span>
                    </a>
                </div>
                <div class="space-y-1 pt-2 border-t border-slate-100">
                    <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Campus Network</div>
                    <a href="{{ route('admin.dashboard') }}#areas-routes" class="{{ $sideLinkClass(false) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-geo-alt-fill text-slate-400"></i> Pickup Points &amp; Areas</span>
                    </a>
                    <a href="{{ route('admin.dashboard') }}#route-distances" class="{{ $sideLinkClass(false) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-signpost-split text-slate-400"></i> Route Distances</span>
                    </a>
                    <a href="{{ route('admin.analytics.index') }}" class="{{ $sideLinkClass(request()->routeIs('admin.analytics.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-bar-chart-line-fill {{ $sideIconClass(request()->routeIs('admin.analytics.*')) }}"></i> Analytics &amp; CSV</span>
                    </a>
                </div>
            @elseif($authUser->isDriver() && !$authUser->isApprovedDriver())
                <div class="space-y-1">
                    <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Onboarding</div>
                    <a href="{{ route('driver.dashboard') }}" class="{{ $sideLinkClass(request()->routeIs('driver.dashboard', 'dashboard')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-grid-1x2-fill {{ $sideIconClass(request()->routeIs('driver.dashboard', 'dashboard')) }}"></i> Dashboard</span>
                    </a>
                    <a href="{{ route('profile.edit') }}" class="{{ $sideLinkClass(request()->routeIs('profile.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-person-gear {{ $sideIconClass(request()->routeIs('profile.*')) }}"></i> Profile &amp; Vehicle</span>
                    </a>
                    <a href="{{ route('safety.index') }}" class="{{ $sideLinkClass(request()->routeIs('safety.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-shield-check {{ $sideIconClass(request()->routeIs('safety.*')) }}"></i> Safety Center</span>
                    </a>
                    <a href="{{ route('complaints.index') }}" class="{{ $sideLinkClass(request()->routeIs('complaints.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-flag {{ $sideIconClass(request()->routeIs('complaints.*')) }}"></i> Support &amp; Reports</span>
                    </a>
                </div>
            @elseif($authUser->isApprovedDriver())
                <div class="space-y-1">
                    <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Driving &amp; Trips</div>
                    <a href="{{ route('driver.dashboard') }}" class="{{ $sideLinkClass(request()->routeIs('driver.dashboard', 'dashboard')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-grid-1x2-fill {{ $sideIconClass(request()->routeIs('driver.dashboard', 'dashboard')) }}"></i> Dashboard</span>
                    </a>
                    <a href="{{ route('rides.index') }}" class="{{ $sideLinkClass(request()->routeIs('rides.index', 'rides.edit')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-car-front-fill {{ $sideIconClass(request()->routeIs('rides.index', 'rides.edit')) }}"></i> My Rides</span>
                    </a>
                    <a href="{{ route('rides.create') }}" class="{{ $sideLinkClass(request()->routeIs('rides.create')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-plus-circle-fill {{ $sideIconClass(request()->routeIs('rides.create')) }}"></i> Offer a Ride</span>
                    </a>
                    <a href="{{ route('bookings.index') }}" class="{{ $sideLinkClass(request()->routeIs('bookings.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-ticket-perforated-fill {{ $sideIconClass(request()->routeIs('bookings.*')) }}"></i> Rider Bookings</span>
                    </a>
                </div>
                <div class="space-y-1 pt-2 border-t border-slate-100">
                    <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Cost Split &amp; Ledger</div>
                    <a href="{{ route('fare-ledger.index') }}" class="{{ $sideLinkClass(request()->routeIs('fare-ledger.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-receipt {{ $sideIconClass(request()->routeIs('fare-ledger.*')) }}"></i> Fare Ledger</span>
                    </a>
                    <a href="{{ route('calculator.index') }}" class="{{ $sideLinkClass(request()->routeIs('calculator.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-calculator {{ $sideIconClass(request()->routeIs('calculator.*')) }}"></i> Fare Estimator</span>
                    </a>
                </div>
                <div class="space-y-1 pt-2 border-t border-slate-100">
                    <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Community &amp; Safety</div>
                    <a href="{{ route('buddies.index') }}" class="{{ $sideLinkClass(request()->routeIs('buddies.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-people-fill {{ $sideIconClass(request()->routeIs('buddies.*')) }}"></i> Buddies &amp; Squads</span>
                    </a>
                    <a href="{{ route('trust.index') }}" class="{{ $sideLinkClass(request()->routeIs('trust.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-patch-check-fill {{ $sideIconClass(request()->routeIs('trust.*')) }}"></i> Trust &amp; Loyalty</span>
                    </a>
                    <a href="{{ route('safety.index') }}" class="{{ $sideLinkClass(request()->routeIs('safety.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-shield-check {{ $sideIconClass(request()->routeIs('safety.*')) }}"></i> Safety Center</span>
                    </a>
                    <a href="{{ route('complaints.index') }}" class="{{ $sideLinkClass(request()->routeIs('complaints.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-flag {{ $sideIconClass(request()->routeIs('complaints.*')) }}"></i> Report an Issue</span>
                    </a>
                    <a href="{{ route('profile.edit') }}" class="{{ $sideLinkClass(request()->routeIs('profile.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-person-gear {{ $sideIconClass(request()->routeIs('profile.*')) }}"></i> Profile &amp; Vehicle</span>
                    </a>
                </div>
            @else
                <div class="space-y-1">
                    <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Find a Ride</div>
                    <a href="{{ route('rider.dashboard') }}" class="{{ $sideLinkClass(request()->routeIs('rider.dashboard', 'dashboard')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-grid-1x2-fill {{ $sideIconClass(request()->routeIs('rider.dashboard', 'dashboard')) }}"></i> Dashboard</span>
                    </a>
                    <a href="{{ route('ride-search.index') }}" class="{{ $sideLinkClass(request()->routeIs('ride-search.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-search {{ $sideIconClass(request()->routeIs('ride-search.*')) }}"></i> Search Rides</span>
                    </a>
                    <a href="{{ route('ride-matching.index') }}" class="{{ $sideLinkClass(request()->routeIs('ride-matching.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-stars {{ $sideIconClass(request()->routeIs('ride-matching.*')) }}"></i> Smart Match</span>
                    </a>
                    <a href="{{ route('favorite-routes.index') }}" class="{{ $sideLinkClass(request()->routeIs('favorite-routes.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-bookmark-star-fill {{ $sideIconClass(request()->routeIs('favorite-routes.*')) }}"></i> Favorite Routes</span>
                    </a>
                    <a href="{{ route('rides.index') }}" class="{{ $sideLinkClass(request()->routeIs('rides.index')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-car-front-fill {{ $sideIconClass(request()->routeIs('rides.index')) }}"></i> Browse All Rides</span>
                    </a>
                </div>
                <div class="space-y-1 pt-2 border-t border-slate-100">
                    <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Trips &amp; Payments</div>
                    <a href="{{ route('bookings.index') }}" class="{{ $sideLinkClass(request()->routeIs('bookings.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-ticket-perforated-fill {{ $sideIconClass(request()->routeIs('bookings.*')) }}"></i> My Bookings</span>
                    </a>
                    <a href="{{ route('fare-ledger.index') }}" class="{{ $sideLinkClass(request()->routeIs('fare-ledger.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-receipt {{ $sideIconClass(request()->routeIs('fare-ledger.*')) }}"></i> Fare Ledger</span>
                    </a>
                    <a href="{{ route('calculator.index') }}" class="{{ $sideLinkClass(request()->routeIs('calculator.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-calculator {{ $sideIconClass(request()->routeIs('calculator.*')) }}"></i> Fare Estimator</span>
                    </a>
                </div>
                <div class="space-y-1 pt-2 border-t border-slate-100">
                    <div class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Community &amp; Safety</div>
                    <a href="{{ route('buddies.index') }}" class="{{ $sideLinkClass(request()->routeIs('buddies.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-people-fill {{ $sideIconClass(request()->routeIs('buddies.*')) }}"></i> Buddies &amp; Squads</span>
                    </a>
                    <a href="{{ route('trust.index') }}" class="{{ $sideLinkClass(request()->routeIs('trust.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-patch-check-fill {{ $sideIconClass(request()->routeIs('trust.*')) }}"></i> Trust &amp; Loyalty</span>
                    </a>
                    <a href="{{ route('safety.index') }}" class="{{ $sideLinkClass(request()->routeIs('safety.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-shield-check {{ $sideIconClass(request()->routeIs('safety.*')) }}"></i> Safety Center</span>
                    </a>
                    <a href="{{ route('complaints.index') }}" class="{{ $sideLinkClass(request()->routeIs('complaints.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-flag {{ $sideIconClass(request()->routeIs('complaints.*')) }}"></i> Report an Issue</span>
                    </a>
                    <a href="{{ route('profile.edit') }}" class="{{ $sideLinkClass(request()->routeIs('profile.*')) }}">
                        <span class="flex items-center gap-2.5"><i class="bi bi-person-gear {{ $sideIconClass(request()->routeIs('profile.*')) }}"></i> Profile &amp; Preferences</span>
                    </a>
                </div>
            @endif
        </div>
    </aside>

    <main class="flex-1 min-w-0">
@else
<main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
@endauth
    @auth
        @if(auth()->user()->trust_warning_message)
            <div class="mb-5 p-4 rounded-2xl border {{ auth()->user()->isTrustRestricted() ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-amber-50 border-amber-200 text-amber-900' }} flex flex-wrap justify-between items-center gap-3 shadow-2xs">
                <div class="flex items-center gap-2.5 text-[15px]">
                    <i class="bi bi-shield-exclamation text-lg"></i>
                    <span>{{ auth()->user()->trust_warning_message }}</span>
                </div>
                <a href="{{ route('trust.index') }}" class="btn-sm-outline shrink-0">View Trust Score</a>
            </div>
        @endif
        @if(auth()->user()->isWarned())
            <div class="mb-5 p-4 rounded-2xl border bg-amber-50 border-amber-200 text-amber-900 flex flex-wrap justify-between items-center gap-3 shadow-2xs">
                <div class="flex items-center gap-2.5 text-[15px]">
                    <i class="bi bi-exclamation-triangle-fill text-lg text-amber-600"></i>
                    <div>
                        <strong>Account Warning ({{ auth()->user()->warning_count }}):</strong>
                        {{ auth()->user()->status_reason ?? 'An administrator issued a formal warning on your account. Please adhere to BRACU Ride Share community guidelines.' }}
                    </div>
                </div>
                <a href="{{ route('complaints.index') }}" class="btn-sm-outline shrink-0">View Notices</a>
            </div>
        @endif
    @endauth

    @if(session('success'))
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-center justify-between gap-3 shadow-2xs auto-disappear-alert print:hidden" data-auto-dismiss="6">
            <div class="flex items-center gap-3 text-[15px] font-medium">
                <i class="bi bi-check-circle-fill text-emerald-600 text-lg"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.closest('.auto-disappear-alert').remove()" class="text-emerald-700 hover:text-emerald-950 cursor-pointer" aria-label="Dismiss">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 flex items-center justify-between gap-3 shadow-2xs auto-disappear-alert print:hidden" data-auto-dismiss="8">
            <div class="flex items-center gap-3 text-[15px] font-medium">
                <i class="bi bi-exclamation-triangle-fill text-rose-600 text-lg"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.closest('.auto-disappear-alert').remove()" class="text-rose-700 hover:text-rose-950 cursor-pointer" aria-label="Dismiss">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 shadow-2xs">
            <div class="flex items-center gap-2 font-semibold text-[15px] mb-1">
                <i class="bi bi-exclamation-octagon-fill text-rose-600"></i>
                <span>Please fix the following errors:</span>
            </div>
            <ul class="list-disc pl-6 space-y-1 text-sm">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
    </main>
@auth
</div>
@endauth

<footer class="border-t border-slate-200 bg-white mt-auto print:hidden">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm text-slate-500">
        <div class="flex items-center gap-2">
            <span class="font-semibold text-[#0B1E3D]">Bracu Ride Share</span>
            <span>&bull;</span>
            <span>Safe, Non-Profit Campus Carpooling for BRAC University</span>
        </div>
        <div>0% Driver Profit &bull; Verified BRACU Community</div>
    </div>
</footer>

<script>
// Dropdown & Mobile Menu Toggles (Vanilla JS)
(function () {
    document.querySelectorAll('[data-dropdown]').forEach(wrapper => {
        const btn = wrapper.querySelector('[data-dropdown-toggle]');
        const menu = wrapper.querySelector('[data-dropdown-menu]');
        if (!btn || !menu) return;

        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const wasHidden = menu.classList.contains('hidden');
            document.querySelectorAll('[data-dropdown-menu]').forEach(m => m.classList.add('hidden'));
            if (wasHidden) menu.classList.remove('hidden');
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('[data-dropdown-menu]').forEach(m => m.classList.add('hidden'));
    });

    const mobileBtn = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    if (mobileBtn && mobileMenu) {
        mobileBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
        });
    }
})();

// Module 2 Feature 5: Disappearing Notifications Countdown, Hover-Pause & Persistence
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function dismissToast(el) {
        if (!el || el.dataset.dismissed === '1') return;
        el.dataset.dismissed = '1';
        el.classList.add('is-hiding');

        const dismissUrl = el.dataset.dismissUrl;
        if (dismissUrl) {
            fetch(dismissUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).catch(() => {});
        }

        setTimeout(() => el.remove(), 380);
    }

    document.querySelectorAll('.disappearing-toast').forEach(toast => {
        const totalSeconds = Math.max(3, parseInt(toast.dataset.duration || '6', 10));
        let remainingMs = totalSeconds * 1000;
        let paused = false;
        const bar = toast.querySelector('.disappearing-toast-bar');
        const secLabel = toast.querySelector('.toast-seconds');

        toast.addEventListener('mouseenter', () => { paused = true; });
        toast.addEventListener('mouseleave', () => { paused = false; });
        toast.querySelector('.toast-close-btn')?.addEventListener('click', () => dismissToast(toast));

        const tickMs = 100;
        const timer = setInterval(() => {
            if (toast.dataset.dismissed === '1') {
                clearInterval(timer);
                return;
            }
            if (paused) return;

            remainingMs -= tickMs;
            if (bar) {
                bar.style.transform = 'scaleX(' + Math.max(0, remainingMs / (totalSeconds * 1000)) + ')';
            }
            if (secLabel) {
                secLabel.textContent = Math.max(0, Math.ceil(remainingMs / 1000));
            }
            if (remainingMs <= 0) {
                clearInterval(timer);
                dismissToast(toast);
            }
        }, tickMs);
    });

    // Auto-disappear standard flash alerts cleanly
    document.querySelectorAll('.auto-disappear-alert').forEach(alertEl => {
        const secs = parseInt(alertEl.dataset.autoDismiss || '6', 10);
        setTimeout(() => {
            alertEl.style.transition = 'opacity 0.3s ease';
            alertEl.style.opacity = '0';
            setTimeout(() => alertEl.remove(), 300);
        }, secs * 1000);
    });
})();
</script>
@stack('scripts')
</body>
</html>
