@extends('layouts.app')
@section('title', 'Profile & Vehicle Management — Bracu Ride Share')

@section('content')
<div class="mb-8">
    <h1 class="page-title">User Profile &amp; Vehicle Management</h1>
    <p class="text-[15px] text-slate-600 mt-1">Manage your personal details, emergency contact, payment preference, and vehicle profile.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    {{-- Personal Details & Ride Preferences --}}
    <div class="lg:col-span-6 space-y-6">
        <div class="card-surface p-6 sm:p-7">
            <h2 class="section-title flex items-center gap-2 mb-5">
                <i class="bi bi-person-gear text-amber-500"></i>
                <span>Personal Details &amp; Preferences</span>
            </h2>
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="form-label-base">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-input-base" required>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label-base">University Email (Locked)</label>
                        <input type="text" value="{{ $user->email }}" class="form-input-base" disabled>
                    </div>
                    <div>
                        <label class="form-label-base">Student ID (Locked)</label>
                        <input type="text" value="{{ $user->student_id }}" class="form-input-base" disabled>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label-base">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-input-base" required>
                    </div>
                    <div>
                        <label class="form-label-base">Gender</label>
                        <select name="gender" class="form-select-base" required>
                            @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $val => $label)
                                <option value="{{ $val }}" @selected(old('gender', $user->gender) === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label-base">Home Area</label>
                    <input type="text" name="home_area" value="{{ old('home_area', $user->home_area) }}" class="form-input-base" required>
                </div>

                <label class="flex items-start gap-3 pt-1 cursor-pointer" for="sameGenderSwitch">
                    <input class="w-4 h-4 mt-1 rounded border-slate-300 text-[#0B1E3D]" type="checkbox" name="same_gender_only" value="1" id="sameGenderSwitch" @checked(old('same_gender_only', $user->same_gender_only))>
                    <span class="text-[15px] text-slate-700">
                        <strong class="text-[#0B1E3D]">Same-Gender-Only Rides</strong> (Only match with students of the same gender)
                    </span>
                </label>

                <div class="pt-4 border-t border-slate-200 space-y-3">
                    <h3 class="text-base font-semibold text-emerald-700 flex items-center gap-2">
                        <i class="bi bi-shield-fill-check"></i>
                        <span>Emergency Contact (Safety Features)</span>
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label-base">Contact Name</label>
                            <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $user->emergency_contact_name) }}" class="form-input-base" placeholder="e.g., Farhana Rahman">
                        </div>
                        <div>
                            <label class="form-label-base">Contact Phone</label>
                            <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $user->emergency_contact_phone) }}" class="form-input-base" placeholder="017XXXXXXXX">
                        </div>
                        <div>
                            <label class="form-label-base">Relationship</label>
                            <input type="text" name="emergency_contact_relation" value="{{ old('emergency_contact_relation', $user->emergency_contact_relation) }}" class="form-input-base" placeholder="Parent / Sibling / Friend">
                        </div>
                        <div>
                            <label class="form-label-base">Contact Email (Optional)</label>
                            <input type="email" name="emergency_contact_email" value="{{ old('emergency_contact_email', $user->emergency_contact_email) }}" class="form-input-base" placeholder="contact@example.com">
                        </div>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-600">
                    <i class="bi bi-shield-lock me-1 text-[#0B1E3D]"></i>
                    <strong>Privacy Guarantee:</strong> Your phone number and email are visible only to users involved in an active (Pending or Confirmed) booking with you.
                </div>

                <button class="btn-navy w-full sm:w-auto">Save Personal Profile</button>
            </form>
        </div>

        @if(!$user->isAdmin())
            <div class="card-surface p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                    <h3 class="section-title flex items-center gap-2">
                        <i class="bi bi-people-fill text-amber-500"></i>
                        <span>Carpool Squad &amp; Trusted Buddies</span>
                    </h3>
                    <a href="{{ route('buddies.index') }}" class="btn-sm-outline">Manage Squad &amp; Buddies</a>
                </div>
                <p class="text-[15px] text-slate-600 mb-3">
                    You have <strong class="text-[#0B1E3D]">{{ $user->buddies()->count() }}</strong> trusted buddy(ies) and belong to <strong class="text-[#0B1E3D]">{{ $user->carpoolSquads()->count() }}</strong> created carpool squad(s).
                </p>
                <a href="{{ route('safety.index') }}" class="text-sm font-semibold text-emerald-700 hover:underline inline-flex items-center gap-1.5">
                    <i class="bi bi-share-fill"></i><span>Open Safety Center to share live ride details with your emergency contact &rarr;</span>
                </a>
            </div>
        @endif
    </div>

    {{-- Payment & Vehicle Column --}}
    <div class="lg:col-span-6 space-y-6">
        <div class="card-surface p-6 sm:p-7">
            <h2 class="section-title flex items-center gap-2 mb-5">
                <i class="bi bi-wallet2 text-amber-500"></i>
                <span>Preferred Reimbursement Method</span>
            </h2>
            <form method="POST" action="{{ route('profile.payment-method.update') }}" id="payment-method-form" class="space-y-4">
                @csrf @method('PUT')
                <div>
                    <label class="form-label-base" for="payment-method">Method</label>
                    <select class="form-select-base" name="method" id="payment-method" required>
                        <option value="cash_on_hand" @selected(old('method', $user->paymentMethod->method ?? 'cash_on_hand') === 'cash_on_hand')>Cash on Hand</option>
                        <option value="bkash" @selected(old('method', $user->paymentMethod->method ?? '') === 'bkash')>bKash</option>
                        <option value="nagad" @selected(old('method', $user->paymentMethod->method ?? '') === 'nagad')>Nagad</option>
                    </select>
                </div>
                <div id="wallet-identifier-field">
                    <label class="form-label-base" for="wallet-identifier">Wallet Mobile Number</label>
                    <input class="form-input-base" type="tel" name="wallet_identifier" id="wallet-identifier" inputmode="tel" autocomplete="tel" pattern="(\+?88)?01[3-9][0-9]{8}" maxlength="20" value="{{ old('wallet_identifier', $user->paymentMethod->wallet_identifier ?? '') }}" placeholder="01XXXXXXXXX">
                </div>
                <p class="text-sm text-slate-500">Only your confirmed or completed ride participants can see the reimbursement contact. Never enter a wallet PIN, password, or OTP.</p>
                <button class="btn-navy">Save Payment Preference</button>
            </form>
        </div>

        @if($user->isDriver())
            <div class="card-surface p-6 sm:p-7">
                <h2 class="section-title flex items-center gap-2 mb-1">
                    <i class="bi bi-car-front text-amber-500"></i>
                    <span>Vehicle &amp; Fuel Efficiency Profile</span>
                </h2>
                <p class="text-sm text-slate-500 mb-5">Updates apply <strong>immediately</strong> to all your future rides and recalculate non-profit fuel costs automatically.</p>

                <form method="POST" action="{{ route('profile.vehicle.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label-base">Vehicle Type</label>
                            <select name="type" class="form-select-base" required>
                                @foreach(['Sedan', 'Hatchback', 'SUV', 'Microbus', 'Bike'] as $t)
                                    <option value="{{ $t }}" @selected(old('type', $user->vehicle->type ?? '') === $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label-base">Model Name</label>
                            <input type="text" name="model_name" value="{{ old('model_name', $user->vehicle->model_name ?? '') }}" class="form-input-base" placeholder="e.g., Toyota Corolla Axio">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                        <div class="sm:col-span-6">
                            <label class="form-label-base">Plate Number</label>
                            <input type="text" name="plate_number" value="{{ old('plate_number', $user->vehicle->plate_number ?? '') }}" class="form-input-base" required>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="form-label-base">Seats</label>
                            <input type="number" name="seat_capacity" min="1" max="12" value="{{ old('seat_capacity', $user->vehicle->seat_capacity ?? 3) }}" class="form-input-base" required>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="form-label-base">Color</label>
                            <input type="text" name="color" value="{{ old('color', $user->vehicle->color ?? '') }}" class="form-input-base" required>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200">
                        <div class="text-sm font-semibold text-emerald-700 mb-3">Non-Profit Fuel Efficiency Profile</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="form-label-base">Fuel Type</label>
                                <select name="fuel_type" id="veh_fuel_type" class="form-select-base" required>
                                    @foreach($defaultFuelPrices as $type => $price)
                                        <option value="{{ $type }}" data-price="{{ $price }}" @selected(old('fuel_type', $user->vehicle->fuel_type ?? 'octane') === $type)>{{ strtoupper($type) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label-base">Efficiency (km/unit)</label>
                                <input type="number" step="0.1" name="fuel_efficiency_km_per_unit" value="{{ old('fuel_efficiency_km_per_unit', $user->vehicle->fuel_efficiency_km_per_unit ?? 12) }}" class="form-input-base" required>
                            </div>
                            <div>
                                <label class="form-label-base">Fuel Price (৳/unit)</label>
                                <input type="number" step="0.5" id="veh_fuel_price" name="fuel_price_per_unit" value="{{ old('fuel_price_per_unit', $user->vehicle->fuel_price_per_unit ?? 135) }}" class="form-input-base" required>
                            </div>
                        </div>
                    </div>

                    <button class="btn-emerald w-full sm:w-auto">Save Vehicle &amp; Sync Future Rides</button>
                </form>
            </div>
        @else
            <div class="card-surface p-6">
                <h2 class="section-title mb-2">Vehicle Management</h2>
                <p class="text-[15px] text-slate-600">
                    Vehicle registration and fuel efficiency profiles are available for <strong>Driver</strong> accounts.
                    As a Rider, you can view every driver's verified vehicle plate, color, and non-profit fuel breakdown before booking.
                </p>
            </div>
        @endif
    </div>
</div>

{{-- Rating & Feedback Summary --}}
<div class="card-surface p-6 sm:p-7 mt-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <div>
            <h2 class="section-title flex items-center gap-2">
                <i class="bi bi-star-fill text-amber-400"></i>
                <span>My Rating &amp; Feedback</span>
            </h2>
            <p class="text-sm text-slate-500">Calculated from verified feedback received on completed trips.</p>
        </div>
        <div class="sm:text-right">
            <div class="text-2xl font-bold text-[#0B1E3D]">
                {{ $ratingCount > 0 ? number_format($averageRating, 2) . ' / 5.00' : 'No ratings yet' }}
            </div>
            <a href="{{ route('users.ratings', $user) }}" class="text-sm font-semibold text-[#0B1E3D] hover:text-amber-600">
                View Full Profile ({{ $ratingCount }} {{ Str::plural('review', $ratingCount) }}) &rarr;
            </a>
        </div>
    </div>

    <div class="divide-y divide-slate-200">
        @forelse($receivedRatings as $rating)
            <div class="py-3.5 text-[15px]">
                <div class="flex justify-between items-center gap-2">
                    <div>
                        <strong class="text-[#0B1E3D]">{{ $rating->rater->name ?? 'BRACU Student' }}</strong>
                        <span class="text-slate-500 text-sm">({{ ucfirst($rating->rater_role) }})</span>
                    </div>
                    <span class="text-amber-400">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="bi {{ $i <= $rating->stars ? 'bi-star-fill' : 'bi-star' }}"></i>
                        @endfor
                    </span>
                </div>
                @if($rating->comment)
                    <p class="text-slate-700 mt-1">{{ $rating->comment }}</p>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500">You have not received any trip ratings yet.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
const paymentMethod = document.getElementById('payment-method');
const walletIdentifierField = document.getElementById('wallet-identifier-field');
const walletIdentifier = document.getElementById('wallet-identifier');
function updateWalletField() {
    const walletSelected = paymentMethod.value === 'bkash' || paymentMethod.value === 'nagad';
    walletIdentifierField.classList.toggle('d-none', !walletSelected);
    walletIdentifier.required = walletSelected;
}
paymentMethod.addEventListener('change', updateWalletField);
updateWalletField();

const ft = document.getElementById('veh_fuel_type');
const fp = document.getElementById('veh_fuel_price');
if (ft && fp) {
    ft.addEventListener('change', () => {
        const opt = ft.options[ft.selectedIndex];
        if (opt.dataset.price) fp.value = opt.dataset.price;
    });
}
</script>
@endpush
