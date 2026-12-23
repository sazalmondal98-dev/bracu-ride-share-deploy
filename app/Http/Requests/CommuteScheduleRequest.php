<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommuteScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'day_of_week' => ['required', 'string', 'max:40'],
            'departure_time' => ['required', 'date_format:H:i'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'pickup_point' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
