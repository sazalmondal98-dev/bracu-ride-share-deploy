@extends('layouts.app')
@section('title', 'Edit Ride — Bracu Ride Share')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="page-title flex items-center gap-2.5">
                <i class="bi bi-pencil-square text-amber-500"></i>
                <span>Edit Posted Ride</span>
            </h1>
        </div>
        <a href="{{ route('driver.dashboard') }}" class="btn-outline-navy">Back to Dashboard</a>
    </div>

    <div class="mb-6 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 text-[15px] flex items-start gap-2.5">
        <i class="bi bi-bell-fill text-amber-600 mt-0.5"></i>
        <div>
            <strong>Instant Rider Notification:</strong> Saving changes to this ride will immediately notify all confirmed and pending riders so nobody is left waiting.
        </div>
    </div>

    <div class="card-surface p-6 sm:p-8">
        <form method="POST" action="{{ route('rides.update', $ride) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label-base">Origin Pickup Point</label>
                    <select name="origin_point_id" id="calc_from_point" class="form-select-base" required>
                        @foreach($pickupPoints as $p)
                            <option value="{{ $p->id }}" @selected(old('origin_point_id', $ride->origin_point_id) == $p->id)>{{ $p->display_label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label-base">Destination Campus Gate / Point</label>
                    <select name="destination_point_id" id="calc_to_point" class="form-select-base" required>
                        @foreach($pickupPoints as $p)
                            <option value="{{ $p->id }}" @selected(old('destination_point_id', $ride->destination_point_id) == $p->id)>{{ $p->display_label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label-base">Departure Date &amp; Time</label>
                    <input type="datetime-local" name="departure_time" class="form-input-base"
                           value="{{ old('departure_time', $ride->departure_time->format('Y-m-d\TH:i')) }}" required>
                </div>
                <div>
                    <label class="form-label-base">Actual Toll Cost (BDT)</label>
                    <input type="number" step="1" name="toll_cost" id="calc_toll" class="form-input-base"
                           value="{{ old('toll_cost', (int) $ride->toll_cost) }}">
                </div>
            </div>

            <div>
                <label class="form-label-base">Change Note for Riders (Optional)</label>
                <input type="text" name="change_note" class="form-input-base" value="{{ old('change_note') }}"
                       placeholder="e.g., Delayed departure by 15 minutes due to traffic">
            </div>

            <label class="inline-flex items-center gap-2.5 text-[15px] text-slate-700 cursor-pointer" for="rideSameGender">
                <input class="w-4 h-4 rounded border-slate-300 text-[#0B1E3D]" type="checkbox" name="same_gender_only" value="1" id="rideSameGender"
                       @checked(old('same_gender_only', $ride->same_gender_only))>
                <span>Restrict this ride to same-gender riders only</span>
            </label>

            <input type="hidden" id="calc_efficiency" value="{{ $user->vehicle->fuel_efficiency_km_per_unit }}">
            <input type="hidden" id="calc_fuel_price" value="{{ $user->vehicle->fuel_price_per_unit }}">
            <input type="hidden" id="calc_passengers" value="{{ $ride->total_seats }}">

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                    <div><span class="text-slate-500 block">Distance</span><strong id="out_distance" class="text-[#0B1E3D]">{{ $ride->distance_km }} km</strong></div>
                    <div><span class="text-slate-500 block">Fuel Charge</span><strong id="out_fuel_cost" class="text-[#0B1E3D]">৳{{ number_format($ride->estimated_fuel_cost, 2) }}</strong></div>
                    <div><span class="text-slate-500 block">Total Cost</span><strong id="out_total_cost" class="text-[#0B1E3D]">৳{{ number_format($ride->total_non_profit_cost, 2) }}</strong></div>
                    <div><span class="text-slate-500 block">At Full Capacity</span><strong id="out_per_passenger" class="text-emerald-700">--</strong>/rider</div>
                </div>
                <div id="calc_route_alert" class="text-rose-600 text-sm mt-2 d-none"></div>
            </div>

            <button class="btn-navy w-full min-h-[48px] text-base">
                <i class="bi bi-save"></i><span>Save Ride Changes &amp; Notify Riders</span>
            </button>
        </form>
    </div>
</div>

<script id="distance-matrix-data" type="application/json">@json($distanceMatrix)</script>
@endsection

@push('scripts')
<script src="{{ asset('js/fare-calculator.js') }}"></script>
@endpush
