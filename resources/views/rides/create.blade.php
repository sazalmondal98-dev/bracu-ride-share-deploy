@extends('layouts.app')
@section('title', 'Post a Ride — Bracu Ride Share')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <h1 class="page-title">Publish a Campus Ride</h1>
        <p class="text-[15px] text-slate-600 mt-1">Choose approved stops and a transparent non-profit fare method. No GPS is used.</p>
    </div>

    <div class="card-surface p-6 sm:p-8">
        <form method="POST" action="{{ route('rides.store') }}" id="ride-form" class="space-y-8">
            @csrf

            {{-- Section 1: Route Info --}}
            <div class="space-y-4">
                <div class="pb-2 border-b border-slate-200 flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-[#0B1E3D] text-amber-300 text-xs font-bold flex items-center justify-center">1</span>
                    <h2 class="section-title">Route Information</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label-base" for="calc_from_point">Origin</label>
                        <select name="origin_point_id" id="calc_from_point" class="form-select-base @error('origin_point_id') border-rose-400 @enderror" required>
                            @foreach($pickupPoints->where('is_campus_gate', false) as $point)
                                <option value="{{ $point->id }}" @selected(old('origin_point_id', $loop->first ? $point->id : null) == $point->id)>{{ $point->display_label }}</option>
                            @endforeach
                        </select>
                        @error('origin_point_id')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label-base" for="calc_to_point">Campus Gate</label>
                        <select name="destination_point_id" id="calc_to_point" class="form-select-base @error('destination_point_id') border-rose-400 @enderror" required>
                            @foreach($pickupPoints->where('is_campus_gate', true) as $point)
                                <option value="{{ $point->id }}" @selected(old('destination_point_id', $loop->first ? $point->id : null) == $point->id)>{{ $point->display_label }}</option>
                            @endforeach
                        </select>
                        @error('destination_point_id')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="form-label-base">Pickup Stops (in route order)</label>
                    <div id="stop-list" class="space-y-2.5">
                        @for($index = 0; $index < 3; $index++)
                            <div class="flex items-center gap-3 stop-row">
                                <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-600 text-xs font-bold flex items-center justify-center shrink-0 stop-number">{{ $index + 1 }}</span>
                                <select name="stop_point_ids[]" class="form-select-base flex-1">
                                    <option value="">No additional stop</option>
                                    @foreach($pickupPoints->where('is_campus_gate', false) as $point)
                                        <option value="{{ $point->id }}">{{ $point->display_label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endfor
                    </div>
                    <button type="button" class="btn-sm-outline mt-3" id="add-stop">
                        <i class="bi bi-plus-lg"></i><span>Add stop</span>
                    </button>
                </div>
            </div>

            {{-- Section 2: Schedule & Preferences --}}
            <div class="space-y-4">
                <div class="pb-2 border-b border-slate-200 flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-[#0B1E3D] text-amber-300 text-xs font-bold flex items-center justify-center">2</span>
                    <h2 class="section-title">Schedule &amp; Preferences</h2>
                </div>

                <div>
                    <label class="form-label-base">Schedule Type</label>
                    <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 gap-1" role="group" aria-label="Ride schedule type">
                        <label class="cursor-pointer">
                            <input class="sr-only peer" type="radio" name="schedule_mode" value="one_time" id="schedule-once" checked>
                            <span class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-semibold text-slate-600 peer-checked:bg-[#0B1E3D] peer-checked:text-white transition-colors">One time</span>
                        </label>
                        <label class="cursor-pointer">
                            <input class="sr-only peer" type="radio" name="schedule_mode" value="recurring" id="schedule-recurring">
                            <span class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-semibold text-slate-600 peer-checked:bg-[#0B1E3D] peer-checked:text-white transition-colors">Recurring</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div id="once-fields">
                        <label class="form-label-base" for="departure-time">Departure Date &amp; Time</label>
                        <input type="datetime-local" name="departure_time" id="departure-time" class="form-input-base @error('departure_time') border-rose-400 @enderror" value="{{ old('departure_time', now()->addDay()->format('Y-m-d\\TH:i')) }}">
                        @error('departure_time')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="d-none recurring-field">
                        <label class="form-label-base" for="schedule-start">First Date</label>
                        <input type="date" name="schedule_start_date" id="schedule-start" class="form-input-base" min="{{ now()->toDateString() }}">
                    </div>
                    <div class="d-none recurring-field">
                        <label class="form-label-base" for="schedule-end">Last Date (max 90 days)</label>
                        <input type="date" name="schedule_end_date" id="schedule-end" class="form-input-base" min="{{ now()->toDateString() }}">
                    </div>
                    <div class="d-none recurring-field">
                        <label class="form-label-base" for="recurring-time">Departure Time</label>
                        <input type="time" name="recurring_departure_time" id="recurring-time" class="form-input-base">
                    </div>
                </div>

                <div class="d-none recurring-field" id="weekday-fields">
                    <label class="form-label-base">Repeat On</label>
                    <div class="flex flex-wrap gap-3">
                        @foreach([0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday'] as $day => $label)
                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm font-medium text-slate-700 cursor-pointer" for="weekday-{{ $day }}">
                                <input class="w-4 h-4 rounded border-slate-300 text-[#0B1E3D]" type="checkbox" name="weekdays[]" value="{{ $day }}" id="weekday-{{ $day }}" checked>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <label class="inline-flex items-center gap-2.5 text-[15px] text-slate-700 cursor-pointer pt-1" for="rideSameGender">
                    <input class="w-4 h-4 rounded border-slate-300 text-[#0B1E3D]" type="checkbox" name="same_gender_only" value="1" id="rideSameGender" @checked($user->same_gender_only)>
                    <span>Restrict this ride to same-gender riders</span>
                </label>
            </div>

            {{-- Section 3: Cost Split & Estimate --}}
            <div class="space-y-4">
                <div class="pb-2 border-b border-slate-200 flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-[#0B1E3D] text-amber-300 text-xs font-bold flex items-center justify-center">3</span>
                    <h2 class="section-title">Cost Split &amp; Notes</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label-base" for="fare-method">Fare Calculation</label>
                        <select name="fare_method" id="fare-method" class="form-select-base" required>
                            <option value="equal_split">Equal split of fuel and toll cost</option>
                            <option value="driver_price">Driver-defined price per seat</option>
                        </select>
                    </div>
                    <div class="d-none" id="seat-price-field">
                        <label class="form-label-base" for="seat-price">Price per Seat (BDT)</label>
                        <input type="number" min="0.01" max="100000" step="0.01" name="price_per_seat" id="seat-price" class="form-input-base">
                    </div>
                    <div>
                        <label class="form-label-base" for="calc_toll">Estimated Toll Cost (BDT)</label>
                        <input type="number" min="0" max="2000" step="0.01" name="toll_cost" id="calc_toll" class="form-input-base" value="0">
                    </div>
                </div>

                <input type="hidden" id="calc_efficiency" value="{{ $user->vehicle->fuel_efficiency_km_per_unit }}">
                <input type="hidden" id="calc_fuel_price" value="{{ $user->vehicle->fuel_price_per_unit }}">
                <input type="hidden" id="calc_passengers" value="{{ $user->vehicle->seat_capacity }}">

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                        <div><span class="text-slate-500 block">Distance</span><strong id="out_distance" class="text-[#0B1E3D]">--</strong></div>
                        <div><span class="text-slate-500 block">Fuel</span><strong id="out_fuel_cost" class="text-[#0B1E3D]">--</strong></div>
                        <div><span class="text-slate-500 block">Estimated Trip Cost</span><strong id="out_total_cost" class="text-[#0B1E3D]">--</strong></div>
                        <div><span class="text-slate-500 block">Equal Split Estimate</span><strong id="out_per_passenger" class="text-emerald-700">--</strong>/rider</div>
                    </div>
                    <div id="calc_route_alert" class="text-rose-600 text-sm mt-2 d-none"></div>
                </div>
            </div>

            <button type="submit" class="btn-navy w-full min-h-[48px] text-base">
                <i class="bi bi-check2-circle"></i><span>Publish Ride</span>
            </button>
        </form>
    </div>
</div>

<script id="distance-matrix-data" type="application/json">@json($distanceMatrix)</script>
@endsection

@push('scripts')
<script src="{{ asset('js/fare-calculator.js') }}"></script>
<script>
const scheduleRadios = document.querySelectorAll('[name="schedule_mode"]');
const onceFields = document.getElementById('once-fields');
const recurringFields = document.querySelectorAll('.recurring-field');
const departureInput = document.getElementById('departure-time');
const recurringInputs = document.querySelectorAll('#schedule-start, #schedule-end, #recurring-time');
const fareMethod = document.getElementById('fare-method');
const seatPriceField = document.getElementById('seat-price-field');
const seatPriceInput = document.getElementById('seat-price');

function updateScheduleFields() {
    const recurring = document.getElementById('schedule-recurring').checked;
    onceFields.classList.toggle('d-none', recurring);
    recurringFields.forEach((field) => field.classList.toggle('d-none', !recurring));
    departureInput.required = !recurring;
    recurringInputs.forEach((input) => { input.required = recurring; });
}

function updateFareFields() {
    const driverPrice = fareMethod.value === 'driver_price';
    seatPriceField.classList.toggle('d-none', !driverPrice);
    seatPriceInput.required = driverPrice;
}

scheduleRadios.forEach((radio) => radio.addEventListener('change', updateScheduleFields));
fareMethod.addEventListener('change', updateFareFields);
updateScheduleFields();
updateFareFields();

document.getElementById('add-stop').addEventListener('click', () => {
    const list = document.getElementById('stop-list');
    if (list.children.length >= 10) return;
    const row = list.firstElementChild.cloneNode(true);
    row.querySelector('select').value = '';
    row.querySelector('.stop-number').textContent = list.children.length + 1;
    list.appendChild(row);
});

document.getElementById('ride-form').addEventListener('submit', (event) => {
    const originId = document.getElementById('calc_from_point').value;
    const destinationId = document.getElementById('calc_to_point').value;
    const seen = new Set();
    const stopInputs = [...document.querySelectorAll('#ride-form [name="stop_point_ids[]"]')];
    let invalidInput = null;

    stopInputs.forEach((input) => {
        input.setCustomValidity('');
        if (!input.value) return;
        if (input.value === originId || input.value === destinationId) {
            input.setCustomValidity('Origin and campus gate cannot be intermediate pickup stops.');
            invalidInput ??= input;
        } else if (seen.has(input.value)) {
            input.setCustomValidity('Choose each pickup point only once.');
            invalidInput ??= input;
        }
        seen.add(input.value);
    });

    if (invalidInput) {
        event.preventDefault();
        invalidInput.reportValidity();
    }
});
</script>
@endpush
