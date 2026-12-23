<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RideMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'           => ['nullable', 'integer', 'exists:users,id'],
            'pickup_point'      => ['required', 'string', 'max:255'],
            'nearby_areas'      => ['nullable', 'array'],
            'nearby_areas.*'    => ['string', 'max:255'],
            'destination'       => ['required', 'string', 'max:255'],
            'date'              => ['required', 'date_format:Y-m-d'],
            'time'              => ['required', 'date_format:H:i'],
            'seats_needed'      => ['nullable', 'integer', 'min:1', 'max:6'],
            'gender_preference' => ['nullable', 'in:any,male,female'],
        ];
    }
}
