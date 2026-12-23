@extends('layouts.app')
@section('title', 'Edit Favorite Route — Bracu Ride Share')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-4">
        <a href="{{ route('favorite-routes.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#0B1E3D] hover:text-amber-600">
            <i class="bi bi-arrow-left"></i><span>Back to Favorite Routes</span>
        </a>
    </div>

    <div class="card-surface p-6 sm:p-8">
        <h1 class="page-title flex items-center gap-2.5 mb-1">
            <i class="bi bi-pencil-square text-amber-500"></i>
            <span>Edit Favorite Route</span>
        </h1>
        <p class="text-[15px] text-slate-500 mb-6">Update your saved commute preferences.</p>

        <form action="{{ route('favorite-routes.update', $route->id) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="form-label-base">Route Label</label>
                <input type="text" name="label" class="form-input-base @error('label') border-rose-400 @enderror"
                       value="{{ old('label', $route->label) }}" required>
                @error('label')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label-base">Pickup Point</label>
                <input type="text" name="pickup_point" class="form-input-base @error('pickup_point') border-rose-400 @enderror"
                       value="{{ old('pickup_point', $route->pickup_point) }}" required>
                @error('pickup_point')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label-base">Destination</label>
                <input type="text" name="destination" class="form-input-base @error('destination') border-rose-400 @enderror"
                       value="{{ old('destination', $route->destination) }}" required>
                @error('destination')<p class="text-sm text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="form-label-base">Preferred Time</label>
                    <input type="time" name="preferred_time" class="form-input-base"
                           value="{{ old('preferred_time', $route->preferred_time ? substr($route->preferred_time, 0, 5) : '') }}">
                </div>
                <div>
                    <label class="form-label-base">Gender Preference</label>
                    <select name="preferred_gender" class="form-select-base">
                        <option value="any" @selected(old('preferred_gender', $route->preferred_gender) === 'any')>Any</option>
                        <option value="male" @selected(old('preferred_gender', $route->preferred_gender) === 'male')>Male</option>
                        <option value="female" @selected(old('preferred_gender', $route->preferred_gender) === 'female')>Female</option>
                    </select>
                </div>
                <div>
                    <label class="form-label-base">Default Seats</label>
                    <input type="number" name="default_seats" min="1" max="6" class="form-input-base"
                           value="{{ old('default_seats', $route->default_seats) }}">
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                <button type="submit" class="btn-navy flex-1">
                    <i class="bi bi-save"></i><span>Save Changes</span>
                </button>
                <a href="{{ route('favorite-routes.index') }}" class="btn-outline-navy">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
