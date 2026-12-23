@extends('layouts.app')
@section('title', 'Safety Center — Bracu Ride Share')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div>
        <h1 class="page-title flex items-center gap-2.5">
            <i class="bi bi-shield-fill-check text-emerald-600"></i>
            <span>Safety Center</span>
        </h1>
        <p class="text-[15px] text-slate-600 mt-1">Manage your emergency contact, toggle same-gender-only rides, and share driver, plate &amp; route details in one click.</p>
    </div>
    <a href="{{ route('complaints.index') }}" class="btn-outline-danger shrink-0 self-start sm:self-center">
        <i class="bi bi-flag-fill"></i><span>Report a Safety Issue</span>
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    {{-- Emergency Contact & Same-Gender Preference --}}
    <div class="lg:col-span-5 space-y-6">
        <div class="card-surface p-6">
            <h2 class="section-title flex items-center gap-2 mb-1">
                <i class="bi bi-person-lines-fill text-amber-500"></i>
                <span>Emergency Contact &amp; Preferences</span>
            </h2>
            <p class="text-sm text-slate-500 mb-5">Save a trusted family member or friend to quickly share trip details before or during any ride.</p>

            <form method="POST" action="{{ route('safety.emergency-contact.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="form-label-base">Emergency Contact Name</label>
                    <input type="text" name="emergency_contact_name"
                           value="{{ old('emergency_contact_name', $user->emergency_contact_name) }}"
                           class="form-input-base" placeholder="e.g., Farhana Rahman" required>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="form-label-base">Contact Phone</label>
                        <input type="text" name="emergency_contact_phone"
                               value="{{ old('emergency_contact_phone', $user->emergency_contact_phone) }}"
                               class="form-input-base" placeholder="017XXXXXXXX" required>
                    </div>
                    <div>
                        <label class="form-label-base">Relationship</label>
                        <select name="emergency_contact_relation" class="form-select-base" required>
                            @foreach(['Parent', 'Sibling', 'Spouse', 'Guardian', 'Close Friend', 'Roommate'] as $rel)
                                <option value="{{ $rel }}" @selected(old('emergency_contact_relation', $user->emergency_contact_relation) === $rel)>{{ $rel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label-base">Contact Email (Optional)</label>
                    <input type="email" name="emergency_contact_email"
                           value="{{ old('emergency_contact_email', $user->emergency_contact_email) }}"
                           class="form-input-base" placeholder="contact@example.com">
                </div>

                <div class="pt-3 border-t border-slate-200">
                    <label class="flex items-start gap-3 cursor-pointer" for="safetySameGenderSwitch">
                        <input class="w-4 h-4 mt-1 rounded border-slate-300 text-[#0B1E3D]" type="checkbox" name="same_gender_only" value="1"
                               id="safetySameGenderSwitch" @checked(old('same_gender_only', $user->same_gender_only))>
                        <div>
                            <div class="font-semibold text-[#0B1E3D] text-[15px]">Same-Gender-Only Rides</div>
                            <div class="text-sm text-slate-500">Only show and match with students of your gender ({{ ucfirst($user->gender) }}).</div>
                        </div>
                    </label>
                </div>

                <button class="btn-emerald w-full">
                    <i class="bi bi-shield-check"></i><span>Save Safety Settings</span>
                </button>
            </form>
        </div>

        <div class="p-5 rounded-2xl bg-slate-100 border border-slate-200">
            <h3 class="font-semibold text-[#0B1E3D] text-[15px] flex items-center gap-2 mb-1.5">
                <i class="bi bi-patch-check-fill text-emerald-600"></i>
                <span>Pre-Booking Verification Promise</span>
            </h3>
            <p class="text-sm text-slate-600 leading-relaxed">
                Before confirming any seat request, riders always see the driver's <strong>Admin-Verified Status</strong> and <strong>Registered Vehicle Plate Number</strong>. Contact information stays private until an active booking exists.
            </p>
        </div>
    </div>

    {{-- Share Active Ride Details & Share History --}}
    <div class="lg:col-span-7 space-y-6">
        <div class="card-surface p-6">
            <h2 class="section-title flex items-center gap-2 mb-1">
                <i class="bi bi-share-fill text-amber-500"></i>
                <span>Share Active Ride Details</span>
            </h2>
            <p class="text-sm text-slate-500 mb-5">
                Share the driver's name, verified status, vehicle plate, and campus route with
                @if($user->hasEmergencyContact())
                    <strong class="text-[#0B1E3D]">{{ $user->emergency_contact_name }}</strong> ({{ $user->emergency_contact_phone }}).
                @else
                    <span class="text-rose-600 font-medium">your emergency contact (save one on the left first)</span>.
                @endif
            </p>

            <div class="space-y-3">
                @forelse($activeBookings as $booking)
                    @php $ride = $booking->ride; @endphp
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="font-bold text-[#0B1E3D] text-base">{{ $ride->originPoint->name }} &rarr; {{ $ride->destinationPoint->name }}</div>
                            <div class="text-sm text-slate-500 flex flex-wrap items-center gap-2">
                                <span><i class="bi bi-clock me-1"></i>{{ $ride->departure_time->format('d M Y, h:i A') }}</span>
                                <span class="{{ $booking->status === 'confirmed' ? 'badge-emerald' : 'badge-amber' }}">{{ ucfirst($booking->status) }}</span>
                            </div>
                            <div class="text-sm text-slate-700 pt-1">
                                <strong>Driver:</strong> {{ $ride->driver->name }}
                                @if($ride->driver_verified)
                                    <span class="badge-emerald ml-1"><i class="bi bi-patch-check-fill"></i> Verified</span>
                                @else
                                    <span class="badge-slate ml-1">Unverified</span>
                                @endif
                            </div>
                            <div class="text-sm text-slate-700">
                                <strong>Vehicle Plate:</strong> <code>{{ $ride->vehicle_plate }}</code>
                                <span class="text-slate-500">({{ $ride->vehicle_summary }})</span>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('safety.bookings.share', $booking) }}" class="shrink-0">
                            @csrf
                            <button class="btn-navy text-sm" @disabled(!$user->hasEmergencyContact())>
                                <i class="bi bi-send-check"></i><span>Share with Contact</span>
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-6 rounded-xl bg-slate-50 border border-slate-200 text-center text-sm text-slate-500">
                        You have no active bookings right now. Once you book or host a ride, you can share its live safety details here.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Share History --}}
        <div class="card-surface p-6">
            <h2 class="section-title flex items-center gap-2 mb-4">
                <i class="bi bi-clock-history text-[#0B1E3D]"></i>
                <span>Recent Shared Ride Safety Logs</span>
            </h2>
            <div class="space-y-3">
                @forelse($safetyShares as $share)
                    @php
                        $isLatest = session('latest_share_id') == $share->id;
                        $smsHref = 'sms:' . preg_replace('/[^0-9+]/', '', $share->contact_phone) . '?body=' . rawurlencode($share->shared_message);
                    @endphp
                    <div class="p-4 rounded-xl border {{ $isLatest ? 'border-emerald-400 bg-emerald-50/40' : 'border-slate-200 bg-white' }}">
                        <div class="flex flex-wrap items-start justify-between gap-2 mb-1.5">
                            <div>
                                <div class="font-semibold text-[#0B1E3D]">{{ $share->route_summary }}</div>
                                <div class="text-sm text-slate-500">
                                    Shared with <strong>{{ $share->contact_name }}</strong> ({{ $share->contact_phone }}) &bull; {{ $share->shared_at->format('d M Y, h:i A') }}
                                </div>
                            </div>
                            <span class="badge-navy">Plate: {{ $share->vehicle_plate }}</span>
                        </div>
                        <div class="text-sm text-slate-700 mb-3">
                            Driver: <strong>{{ $share->driver_name }}</strong>
                            @if($share->driver_verified)
                                <span class="badge-emerald ml-1"><i class="bi bi-patch-check-fill"></i> Verified</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('safety.shared.show', $share->share_token) }}" target="_blank" class="btn-sm-outline">
                                <i class="bi bi-box-arrow-up-right"></i><span>Open Trip Card</span>
                            </a>
                            <button type="button" class="btn-sm-outline copy-share-btn" data-message="{{ $share->shared_message }}">
                                <i class="bi bi-clipboard"></i><span>Copy Details</span>
                            </button>
                            <a href="{{ $smsHref }}" class="inline-flex items-center gap-1.5 min-h-[38px] px-3.5 py-1.5 text-sm font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg">
                                <i class="bi bi-chat-dots"></i><span>Send SMS</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No ride details have been shared yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.copy-share-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(btn.dataset.message || '');
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check-lg"></i><span>Copied!</span>';
            setTimeout(() => { btn.innerHTML = original; }, 2000);
        } catch (e) {
            alert(btn.dataset.message || '');
        }
    });
});
</script>
@endpush
