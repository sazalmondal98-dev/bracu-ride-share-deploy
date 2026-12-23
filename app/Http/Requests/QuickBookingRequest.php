<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QuickBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'           => ['nullable', 'integer', 'exists:users,id'],
            'ride_id'           => ['required', 'integer', 'exists:rides,id'],
            'favorite_route_id' => ['nullable', 'integer', 'exists:favorite_routes,id'],
            'seats_booked'      => ['required', 'integer', 'min:1', 'max:6'],
            'pickup_stop'       => ['nullable', 'string', 'max:255'],
        ];
    }
}
