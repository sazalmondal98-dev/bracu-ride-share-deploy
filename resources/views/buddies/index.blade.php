@extends('layouts.app')
@section('title', 'Carpool Squad & Trusted Buddies — Bracu Ride Share')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="page-title flex items-center gap-2.5">
            <i class="bi bi-people-fill text-amber-500"></i>
            <span>Carpool Squad &amp; Trusted Buddies</span>
        </h1>
        <p class="text-[15px] text-slate-600 mt-1">Form private neighborhood carpool squads, prioritize familiar peers' ride requests, and share regular commuting schedules.</p>
    </div>
    <div class="flex flex-wrap gap-2.5">
        <a href="{{ route('profile.edit') }}" class="btn-outline-navy"><i class="bi bi-person-gear"></i><span>Back to Profile</span></a>
        <a href="{{ route('bookings.index') }}" class="btn-navy"><i class="bi bi-star-fill text-amber-400"></i><span>Prioritized Bookings</span></a>
    </div>
</div>

{{-- Status / Section Tabs --}}
<div class="flex flex-wrap gap-2 p-1.5 bg-white border border-slate-200 rounded-2xl shadow-2xs mb-8 w-fit" id="buddyTabs">
    <button type="button" data-tab="all" class="buddy-tab-btn px-4 py-2 rounded-xl text-sm font-semibold bg-[#0B1E3D] text-white cursor-pointer transition-colors">
        Overview
    </button>
    <button type="button" data-tab="buddies" class="buddy-tab-btn px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer transition-colors">
        My Buddies ({{ $buddies->count() }})
    </button>
    <button type="button" data-tab="squads" class="buddy-tab-btn px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer transition-colors">
        My Squads ({{ $squads->count() }})
    </button>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    {{-- Left Column: Trusted Buddy List --}}
    <div class="lg:col-span-5 space-y-6" data-tab-panel="buddies">
        <div class="card-surface p-6">
            <h2 class="section-title flex items-center gap-2 mb-1">
                <i class="bi bi-person-heart text-amber-500"></i>
                <span>Add Trusted Buddy</span>
            </h2>
            <p class="text-sm text-slate-500 mb-5">Ride requests from your trusted buddies and squad members are automatically prioritized.</p>

            <form method="POST" action="{{ route('buddies.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="form-label-base">Link Registered BRACU Student (Optional)</label>
                    <select name="buddy_user_id" id="buddyPeerSelect" class="form-select-base">
                        <option value="">-- Or enter manually below --</option>
                        @foreach($campusPeers as $peer)
                            <option value="{{ $peer->id }}"
                                data-name="{{ $peer->name }}"
                                data-phone="{{ $peer->phone }}"
                                data-area="{{ $peer->home_area }}">
                                {{ $peer->name }} ({{ $peer->student_id }}) — {{ ucfirst($peer->role) }} &bull; {{ $peer->home_area ?? 'Area N/A' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label-base">Buddy Full Name</label>
                    <input type="text" name="name" id="buddyNameInput" value="{{ old('name') }}" class="form-input-base" placeholder="e.g., Nafisur Rahman">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="form-label-base">Phone Number</label>
                        <input type="text" name="phone" id="buddyPhoneInput" value="{{ old('phone') }}" class="form-input-base" placeholder="017XXXXXXXX">
                    </div>
                    <div>
                        <label class="form-label-base">Pickup Area</label>
                        <input type="text" name="pickup_area" id="buddyAreaInput" value="{{ old('pickup_area', $user->home_area) }}" class="form-input-base" required placeholder="e.g., Uttara Sector 7">
                    </div>
                </div>
                <div>
                    <label class="form-label-base">Residential Neighborhood / Building</label>
                    <input type="text" name="neighborhood_building" value="{{ old('neighborhood_building') }}" class="form-input-base" placeholder="e.g., Concord Tower, Road 12">
                </div>
                <label class="inline-flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer" for="buddyTrustedCheck">
                    <input class="w-4 h-4 rounded border-slate-300 text-[#0B1E3D]" type="checkbox" name="is_trusted" value="1" id="buddyTrustedCheck" checked>
                    <span>Mark as Trusted Peer (prioritize ride requests)</span>
                </label>
                <button type="submit" class="btn-navy w-full">
                    <i class="bi bi-person-plus-fill"></i><span>Add to Trusted Buddies</span>
                </button>
            </form>
        </div>

        <div class="card-surface p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="section-title flex items-center gap-2">
                    <i class="bi bi-shield-check text-emerald-600"></i>
                    <span>My Trusted Buddies</span>
                </h2>
                <span class="badge-navy">{{ $buddies->count() }}</span>
            </div>

            <div class="space-y-3">
                @forelse($buddies as $buddy)
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-full bg-[#0B1E3D] text-amber-300 font-bold text-sm flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($buddy->name, 0, 1)) }}
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-semibold text-[#0B1E3D] text-[15px]">{{ $buddy->name }}</span>
                                    @if($buddy->is_trusted)
                                        <span class="badge-emerald">Trusted</span>
                                    @endif
                                    @if($buddy->buddyUser)
                                        <span class="badge-navy">{{ ucfirst($buddy->buddyUser->role) }}</span>
                                    @endif
                                </div>
                                <div class="text-sm text-slate-500 mt-1">
                                    <i class="bi bi-telephone me-1"></i>{{ $buddy->phone }} &bull;
                                    <i class="bi bi-geo-alt me-1"></i>{{ $buddy->pickup_area }}
                                </div>
                                @if($buddy->neighborhood_building)
                                    <div class="text-xs text-slate-500 mt-0.5"><i class="bi bi-building me-1"></i>{{ $buddy->neighborhood_building }}</div>
                                @endif
                            </div>
                        </div>
                        <form method="POST" action="{{ route('buddies.destroy', $buddy->id) }}">
                            @csrf
                            @method('DELETE')
                            <button class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-rose-600 bg-white border border-rose-200 hover:bg-rose-50 cursor-pointer" title="Remove Buddy">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-6 rounded-xl bg-slate-50 border border-slate-200 text-center text-sm text-slate-500">
                        No trusted buddies added yet. Add familiar neighbors or classmates above!
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Right Column: Private Carpool Squads & Shared Commute Schedules --}}
    <div class="lg:col-span-7 space-y-6" data-tab-panel="squads">
        <div class="card-surface p-6">
            <h2 class="section-title flex items-center gap-2 mb-1">
                <i class="bi bi-houses-fill text-amber-500"></i>
                <span>Create Private Carpool Squad</span>
            </h2>
            <p class="text-sm text-slate-500 mb-5">Group students from the same residential neighborhood or building to coordinate regular campus commutes.</p>

            <form method="POST" action="{{ route('squads.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label-base">Squad Name</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-input-base" placeholder="e.g., Uttara Sector 7 Morning Crew" required>
                    </div>
                    <div>
                        <label class="form-label-base">Neighborhood / Building</label>
                        <input type="text" name="neighborhood" value="{{ old('neighborhood', $user->home_area) }}" class="form-input-base" placeholder="e.g., Sector 7, House 14 / Block C" required>
                    </div>
                    <div>
                        <label class="form-label-base">Common Pickup Area</label>
                        <input type="text" name="pickup_area" value="{{ old('pickup_area', $user->home_area) }}" class="form-input-base" placeholder="e.g., Uttara Sector 7 (Jashimuddin)" required>
                    </div>
                    <div>
                        <label class="form-label-base">Campus Destination</label>
                        <input type="text" name="destination" value="{{ old('destination', 'BRACU Merul Badda Main Gate') }}" class="form-input-base" required>
                    </div>
                </div>
                <div>
                    <label class="form-label-base">Description / Commute Rules (Optional)</label>
                    <input type="text" name="description" value="{{ old('description') }}" class="form-input-base" placeholder="e.g., Sunday–Thursday 8:00 AM class commuters">
                </div>
                <button type="submit" class="btn-emerald">
                    <i class="bi bi-plus-circle"></i><span>Create Carpool Squad</span>
                </button>
            </form>
        </div>

        @forelse($squads as $squad)
            <div class="card-surface p-6 space-y-6">
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-200">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-xl font-bold text-[#0B1E3D]">{{ $squad->name }}</h3>
                            <span class="badge-navy">{{ $squad->neighborhood ?? $squad->pickup_area }}</span>
                        </div>
                        <div class="text-sm text-slate-600 mt-1">
                            <i class="bi bi-signpost-split text-amber-500 me-1"></i>
                            <strong>{{ $squad->pickup_area }}</strong> &rarr; <strong>{{ $squad->destination }}</strong>
                        </div>
                        @if($squad->description)
                            <p class="text-sm text-slate-500 mt-1">{{ $squad->description }}</p>
                        @endif
                    </div>
                    @if($squad->creator_id === $user->id)
                        <form method="POST" action="{{ route('squads.destroy', $squad->id) }}">
                            @csrf
                            @method('DELETE')
                            <button class="inline-flex items-center gap-1.5 min-h-[38px] px-3 py-1.5 text-sm font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg cursor-pointer">
                                <i class="bi bi-trash"></i><span>Delete</span>
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Squad Members --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Squad Members ({{ $squad->members->count() }})</h4>
                    <div class="divide-y divide-slate-200 border border-slate-200 rounded-xl overflow-hidden mb-4">
                        @foreach($squad->members as $member)
                            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 bg-white text-sm">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="w-7 h-7 rounded-full bg-slate-100 text-[#0B1E3D] font-bold text-xs flex items-center justify-center">
                                        {{ strtoupper(substr($member->member_name, 0, 1)) }}
                                    </span>
                                    <strong class="text-[#0B1E3D]">{{ $member->member_name }}</strong>
                                    @if($member->member_phone)
                                        <span class="text-slate-500">({{ $member->member_phone }})</span>
                                    @endif
                                    <span class="{{ $member->role === 'leader' ? 'badge-navy' : 'badge-slate' }}">{{ ucfirst($member->role) }}</span>
                                    <span class="{{ $member->status === 'accepted' ? 'badge-emerald' : 'badge-amber' }}">{{ ucfirst($member->status) }}</span>
                                </div>
                                <div class="flex gap-1.5">
                                    @if($member->status === 'invited' && ($squad->creator_id === $user->id || $member->user_id === $user->id))
                                        <form method="POST" action="{{ route('squads.members.accept', [$squad->id, $member->id]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="px-2.5 py-1 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg cursor-pointer">Accept</button>
                                        </form>
                                    @endif
                                    @if($member->role !== 'leader' && ($squad->creator_id === $user->id || $member->user_id === $user->id))
                                        <form method="POST" action="{{ route('squads.members.remove', [$squad->id, $member->id]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="px-2.5 py-1 text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg cursor-pointer">Remove</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Invite Member Form --}}
                    <form action="{{ route('squads.invite', $squad->id) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                        @csrf
                        <div class="sm:col-span-4">
                            <select name="buddy_id" class="form-select-base min-h-[38px] py-1 text-sm">
                                <option value="">-- Invite Trusted Buddy --</option>
                                @foreach($buddies as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->pickup_area }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <select name="user_id" class="form-select-base min-h-[38px] py-1 text-sm">
                                <option value="">-- Or BRACU Student --</option>
                                @foreach($campusPeers as $peer)
                                    <option value="{{ $peer->id }}">{{ $peer->name }} ({{ $peer->student_id }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <button type="submit" class="btn-sm-navy w-full"><i class="bi bi-envelope-plus"></i><span>Invite to Squad</span></button>
                        </div>
                    </form>
                </div>

                {{-- Shared Commute Schedules --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Shared Commuting Schedules ({{ $squad->schedules->count() }})</h4>
                    @if($squad->schedules->isEmpty())
                        <p class="text-sm text-slate-500 mb-3">No commuting schedules shared yet.</p>
                    @else
                        <div class="overflow-x-auto border border-slate-200 rounded-xl mb-3">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        <th class="px-4 py-2.5">Day</th>
                                        <th class="px-4 py-2.5">Departure / Return</th>
                                        <th class="px-4 py-2.5">Route</th>
                                        <th class="px-4 py-2.5">Notes</th>
                                        <th class="px-4 py-2.5"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    @foreach($squad->schedules as $schedule)
                                        <tr>
                                            <td class="px-4 py-2.5 font-semibold text-[#0B1E3D]">{{ $schedule->day_of_week }}</td>
                                            <td class="px-4 py-2.5">
                                                {{ substr($schedule->departure_time, 0, 5) }}
                                                @if($schedule->return_time)
                                                    <span class="text-slate-400">/ {{ substr($schedule->return_time, 0, 5) }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2.5">{{ $schedule->pickup_point }} &rarr; {{ $schedule->destination }}</td>
                                            <td class="px-4 py-2.5 text-slate-500">{{ $schedule->notes ?? '—' }}</td>
                                            <td class="px-4 py-2.5 text-right">
                                                @if($squad->creator_id === $user->id || $schedule->user_id === $user->id)
                                                    <form action="{{ route('squads.schedules.destroy', [$squad->id, $schedule->id]) }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="px-2 py-0.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded cursor-pointer">&times;</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <form action="{{ route('squads.schedules.store', $squad->id) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                        @csrf
                        <div class="sm:col-span-3">
                            <select name="day_of_week" class="form-select-base min-h-[38px] py-1 text-sm" required>
                                @foreach(['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Saturday', 'Sun–Thu'] as $day)
                                    <option value="{{ $day }}">{{ $day }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <input type="time" name="departure_time" class="form-input-base min-h-[38px] py-1 text-sm" value="08:00" required title="Departure Time">
                        </div>
                        <div class="sm:col-span-2">
                            <input type="time" name="return_time" class="form-input-base min-h-[38px] py-1 text-sm" value="15:30" title="Return Time (Optional)">
                        </div>
                        <div class="sm:col-span-5">
                            <input type="text" name="notes" class="form-input-base min-h-[38px] py-1 text-sm" placeholder="Notes (e.g., Meet at Gate 1)">
                        </div>
                        <div class="sm:col-span-4">
                            <input type="text" name="pickup_point" class="form-input-base min-h-[38px] py-1 text-sm" value="{{ $squad->pickup_area }}" required>
                        </div>
                        <div class="sm:col-span-4">
                            <input type="text" name="destination" class="form-input-base min-h-[38px] py-1 text-sm" value="{{ $squad->destination }}" required>
                        </div>
                        <div class="sm:col-span-4">
                            <button type="submit" class="btn-sm-navy w-full"><i class="bi bi-calendar-plus"></i><span>Share Schedule</span></button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="card-surface p-8 text-center text-slate-500">
                No carpool squads yet. Create a private squad above to invite your neighborhood buddies and share commuting schedules!
            </div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('buddyPeerSelect')?.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    if (!opt || !opt.value) return;
    document.getElementById('buddyNameInput').value = opt.dataset.name || '';
    document.getElementById('buddyPhoneInput').value = opt.dataset.phone || '';
    if (opt.dataset.area) {
        document.getElementById('buddyAreaInput').value = opt.dataset.area;
    }
});

document.querySelectorAll('.buddy-tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const target = btn.dataset.tab;
        document.querySelectorAll('.buddy-tab-btn').forEach(b => {
            b.classList.remove('bg-[#0B1E3D]', 'text-white');
            b.classList.add('text-slate-600', 'hover:bg-slate-100');
        });
        btn.classList.add('bg-[#0B1E3D]', 'text-white');
        btn.classList.remove('text-slate-600', 'hover:bg-slate-100');

        document.querySelectorAll('[data-tab-panel]').forEach(panel => {
            if (target === 'all' || panel.dataset.tabPanel === target) {
                panel.classList.remove('hidden');
            } else {
                panel.classList.add('hidden');
            }
        });
    });
});
</script>
@endpush
