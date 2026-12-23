@extends('layouts.app')
@section('title', 'Register — Bracu Ride Share')

@section('content')
<div class="max-w-5xl mx-auto py-4 sm:py-6">
    <div class="bg-white rounded-3xl shadow-md border border-slate-200/80 overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        {{-- Left Navy Hero Panel --}}
        <div class="lg:col-span-4 bg-gradient-to-br from-[#0B1E3D] via-[#0F2942] to-[#163A5F] text-white p-8 flex flex-col justify-between">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-amber-400/15 border border-amber-400/30 text-amber-300 text-xs font-semibold mb-6">
                    <i class="bi bi-mortarboard-fill"></i>
                    <span>Verified BRACU Students Only</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight mb-4">
                    Join the Campus Carpool Network
                </h1>
                <p class="text-[15px] text-slate-200 leading-relaxed mb-6">
                    Only BRAC University students (<code>@g.bracu.ac.bd</code> / <code>@bracu.ac.bd</code>) can register.
                </p>

                <ul class="space-y-3 text-sm text-slate-200">
                    <li class="flex items-start gap-2.5">
                        <i class="bi bi-check-circle-fill text-emerald-400 mt-0.5"></i>
                        <span>Admin-verified driver licenses &amp; vehicle plates</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i class="bi bi-check-circle-fill text-emerald-400 mt-0.5"></i>
                        <span>Transparent distance-based fuel &amp; toll split</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i class="bi bi-check-circle-fill text-emerald-400 mt-0.5"></i>
                        <span>Optional same-gender filter &amp; emergency trip sharing</span>
                    </li>
                </ul>
            </div>

            <div class="mt-8 pt-6 border-t border-white/15 text-sm text-slate-300">
                Already registered?
                <a href="{{ route('login') }}" class="font-semibold text-amber-300 hover:text-amber-200 underline underline-offset-4 ml-1">Sign in here</a>
            </div>
        </div>

        {{-- Right Form Card --}}
        <div class="lg:col-span-8 p-8 sm:p-10">
            <div class="mb-6">
                <h2 class="text-[28px] font-bold text-[#0B1E3D] tracking-tight">Student Registration</h2>
                <p class="text-[15px] text-slate-500 mt-1">Create your verified BRACU Ride Share account.</p>
            </div>

            <form method="POST" action="{{ route('register') }}" class="space-y-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label-base">Full Name</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-input-base @error('name') border-rose-400 @enderror" required>
                        @error('name')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label-base">BRACU Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-input-base @error('email') border-rose-400 @enderror" placeholder="student@g.bracu.ac.bd" required>
                        @error('email')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label-base">Student ID</label>
                        <input type="text" name="student_id" value="{{ old('student_id') }}" class="form-input-base @error('student_id') border-rose-400 @enderror" placeholder="23201362" required>
                        @error('student_id')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label-base">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="form-input-base @error('phone') border-rose-400 @enderror" placeholder="017XXXXXXXX" required>
                        @error('phone')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label-base">Gender</label>
                        <select name="gender" class="form-select-base" required>
                            <option value="male" @selected(old('gender') === 'male')>Male</option>
                            <option value="female" @selected(old('gender') === 'female')>Female</option>
                            <option value="other" @selected(old('gender') === 'other')>Other</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label-base">Home Area</label>
                        <input type="text" name="home_area" value="{{ old('home_area') }}" class="form-input-base" placeholder="e.g., Uttara, Dhanmondi, Mirpur" required>
                    </div>
                    <div>
                        <label class="form-label-base">Register As</label>
                        <select name="role" id="role_select" class="form-select-base" required>
                            <option value="rider" @selected(old('role') === 'rider')>Rider (Looking for rides)</option>
                            <option value="driver" @selected(old('role') === 'driver')>Driver (Offer non-profit rides)</option>
                        </select>
                    </div>
                </div>

                {{-- Driver-only fields --}}
                <div id="driver_fields" class="{{ old('role') === 'driver' ? '' : 'd-none' }}">
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
                        <div class="flex items-center gap-2 text-[#0B1E3D] font-semibold text-base">
                            <i class="bi bi-car-front-fill text-amber-500"></i>
                            <span>Driver License &amp; Vehicle Details (Admin Approval Required)</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label-base">Driving License Number</label>
                                <input type="text" name="license_number" value="{{ old('license_number') }}" class="form-input-base driver-req">
                            </div>
                            <div>
                                <label class="form-label-base">Plate Number</label>
                                <input type="text" name="plate_number" value="{{ old('plate_number') }}" class="form-input-base driver-req" placeholder="DHAKA METRO-GA XX-XXXX">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                            <div>
                                <label class="form-label-base">Vehicle Type</label>
                                <select name="vehicle_type" class="form-select-base driver-req">
                                    @foreach(['Sedan', 'Hatchback', 'SUV', 'Microbus', 'Bike'] as $t)
                                        <option value="{{ $t }}" @selected(old('vehicle_type') === $t)>{{ $t }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label-base">Model Name</label>
                                <input type="text" name="model_name" value="{{ old('model_name') }}" class="form-input-base" placeholder="Toyota Axio">
                            </div>
                            <div>
                                <label class="form-label-base">Seats</label>
                                <input type="number" name="seat_capacity" value="{{ old('seat_capacity', 3) }}" min="1" max="12" class="form-input-base driver-req">
                            </div>
                            <div>
                                <label class="form-label-base">Color</label>
                                <input type="text" name="color" value="{{ old('color') }}" class="form-input-base driver-req" placeholder="White">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label-base">Fuel Type</label>
                                <select name="fuel_type" class="form-select-base driver-req">
                                    @foreach($defaultFuelPrices as $type => $price)
                                        <option value="{{ $type }}" @selected(old('fuel_type') === $type)>{{ strtoupper($type) }} (৳{{ $price }}/unit)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label-base">Base Fuel Efficiency (km per L/m³)</label>
                                <input type="number" step="0.5" name="fuel_efficiency_km_per_unit" value="{{ old('fuel_efficiency_km_per_unit', 12) }}" class="form-input-base driver-req">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label-base">Password (min 8 chars)</label>
                        <input type="password" name="password" class="form-input-base @error('password') border-rose-400 @enderror" required>
                        @error('password')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label-base">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-input-base" required>
                    </div>
                </div>

                <button type="submit" class="btn-navy w-full min-h-[48px] text-base mt-2">
                    <span>Create Account</span>
                    <i class="bi bi-check2-circle"></i>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('role_select').addEventListener('change', function () {
    const isDriver = this.value === 'driver';
    document.getElementById('driver_fields').classList.toggle('d-none', !isDriver);
    document.querySelectorAll('.driver-req').forEach(el => el.required = isDriver);
});
</script>
@endpush
