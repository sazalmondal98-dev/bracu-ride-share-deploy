@extends('layouts.app')
@section('title', 'Non-Profit Fare Estimator & Cost-Split Calculator — Bracu Ride Share')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div>
        <h1 class="page-title">Non-Profit Fare Estimator &amp; Cost-Split Calculator</h1>
        <p class="text-[15px] text-slate-600 mt-1">Computes exact fuel &amp; toll expenses from predefined pickup points (no GPS) and divides them evenly across passengers with 0% driver profit.</p>
    </div>
    <span class="badge-emerald text-sm px-4 py-2 shrink-0 self-start sm:self-center">
        <i class="bi bi-patch-check-fill"></i><span>0% Profit Verified</span>
    </span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-5">
        <div class="card-surface p-6 space-y-4">
            <h2 class="section-title">Route &amp; Vehicle Parameters</h2>

            <div>
                <label class="form-label-base">Pickup Point</label>
                <select id="calc_from_point" class="form-select-base">
                    @foreach($pickupPoints as $p)
                        <option value="{{ $p->id }}" @selected(!$p->is_campus_gate && $loop->first)>{{ $p->display_label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label-base">Drop-off Point (Campus Gate / Area)</label>
                <select id="calc_to_point" class="form-select-base">
                    @foreach($pickupPoints as $p)
                        <option value="{{ $p->id }}" @selected($p->is_campus_gate && $p->name === 'BRACU Merul Badda Main Gate')>{{ $p->display_label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label-base">Fuel Type</label>
                    <select id="calc_fuel_type" class="form-select-base">
                        @foreach($defaultFuelPrices as $type => $price)
                            <option value="{{ $type }}" @selected(optional($user->vehicle)->fuel_type === $type)>{{ strtoupper($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label-base">Fuel Price (৳ / L or m³)</label>
                    <input type="number" step="0.5" id="calc_fuel_price" class="form-input-base" value="{{ optional($user->vehicle)->fuel_price_per_unit ?? 135 }}">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label-base">Vehicle Efficiency (km / unit)</label>
                    <input type="number" step="0.5" id="calc_efficiency" class="form-input-base" value="{{ optional($user->vehicle)->fuel_efficiency_km_per_unit ?? 12.5 }}">
                </div>
                <div>
                    <label class="form-label-base">Toll Expense (৳)</label>
                    <input type="number" step="1" id="calc_toll" class="form-input-base" value="0">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                <div>
                    <label class="form-label-base">Number of Passengers</label>
                    <input type="number" min="1" max="12" id="calc_passengers" class="form-input-base" value="2">
                </div>
                <label class="inline-flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer pb-2.5" for="calc_include_driver">
                    <input class="w-4 h-4 rounded border-slate-300 text-[#0B1E3D]" type="checkbox" id="calc_include_driver">
                    <span>Include driver in equal split</span>
                </label>
            </div>

            <div id="calc_route_alert" class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm d-none"></div>
        </div>
    </div>

    <div class="lg:col-span-7 space-y-6">
        <div class="card-surface p-6">
            <h2 class="section-title mb-4">Transparent Cost Breakdown</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center mb-5">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-xs font-medium text-slate-500">Distance Covered</div>
                    <div id="out_distance" class="text-2xl font-bold text-[#0B1E3D] mt-1">--</div>
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-xs font-medium text-slate-500">Fuel Required</div>
                    <div id="out_fuel_units" class="text-2xl font-bold text-[#0B1E3D] mt-1">--</div>
                </div>
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                    <div class="text-xs font-semibold text-emerald-700">Your Per-Person Share</div>
                    <div id="out_per_passenger" class="text-2xl font-bold text-emerald-700 mt-1">--</div>
                </div>
            </div>

            <div class="divide-y divide-slate-200 border border-slate-200 rounded-xl overflow-hidden text-[15px]">
                <div class="flex justify-between px-4 py-3 bg-white">
                    <span class="text-slate-600">Calculated Fuel Charge (Distance &divide; Efficiency &times; Rate)</span>
                    <strong id="out_fuel_cost" class="text-[#0B1E3D]">--</strong>
                </div>
                <div class="flex justify-between px-4 py-3 bg-white">
                    <span class="text-slate-600">Actual Toll Expense (Elevated Expressway / Flyover)</span>
                    <strong id="out_toll_cost" class="text-[#0B1E3D]">--</strong>
                </div>
                <div class="flex justify-between px-4 py-3 bg-white">
                    <span class="text-slate-600">Driver Profit Margin (Strictly Non-Commercial)</span>
                    <strong class="text-emerald-600">৳0.00</strong>
                </div>
                <div class="flex justify-between px-4 py-3.5 bg-slate-50 font-bold text-[#0B1E3D]">
                    <span>Total Non-Profit Ride Cost</span>
                    <span id="out_total_cost">--</span>
                </div>
            </div>
        </div>

        <div class="card-surface overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70">
                <h2 class="section-title">Dynamic Cost-Split Comparison (More Passengers = Lower Share)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-[15px]">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3.5">Split Scenario</th>
                            <th class="px-6 py-3.5">Total Cost</th>
                            <th class="px-6 py-3.5">Cost Per Person</th>
                            <th class="px-6 py-3.5">Compliance</th>
                        </tr>
                    </thead>
                    <tbody id="split_breakdown_body" class="divide-y divide-slate-200 [&>tr>td]:px-6 [&>tr>td]:py-3.5"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script id="distance-matrix-data" type="application/json">@json($distanceMatrix)</script>
<script id="fuel-prices-data" type="application/json">@json($defaultFuelPrices)</script>
@endsection

@push('scripts')
<script src="{{ asset('js/fare-calculator.js') }}"></script>
@endpush
