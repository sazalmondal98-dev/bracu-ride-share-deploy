<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RideSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pickup_point'      => ['nullable', 'string', 'max:255'],
            'destination'       => ['nullable', 'string', 'max:255'],
            'date'              => ['nullable', 'date_format:Y-m-d'],
            'time'              => ['nullable', 'date_format:H:i'],
            'max_price'         => ['nullable', 'numeric', 'min:0'],
            'min_seats'         => ['nullable', 'integer', 'min:1', 'max:8'],
            'min_rating'        => ['nullable', 'numeric', 'min:0', 'max:5'],
            'gender_preference' => ['nullable', 'in:any,male,female'],
        ];
    }
}
