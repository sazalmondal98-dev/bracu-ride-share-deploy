<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FavoriteRouteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'          => ['nullable', 'integer', 'exists:users,id'],
            'label'            => ['required', 'string', 'max:100'],
            'pickup_point'     => ['required', 'string', 'max:255'],
            'destination'      => ['required', 'string', 'max:255'],
            'preferred_time'   => ['nullable', 'date_format:H:i'],
            'preferred_gender' => ['nullable', 'in:any,male,female'],
            'default_seats'    => ['nullable', 'integer', 'min:1', 'max:6'],
        ];
    }
}
