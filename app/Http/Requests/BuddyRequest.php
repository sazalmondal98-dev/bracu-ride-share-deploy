<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BuddyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'buddy_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'name' => ['required_without:buddy_user_id', 'nullable', 'string', 'max:120'],
            'phone' => ['required_without:buddy_user_id', 'nullable', 'string', 'max:30'],
            'pickup_area' => ['required', 'string', 'max:120'],
            'neighborhood_building' => ['nullable', 'string', 'max:150'],
            'is_trusted' => ['nullable', 'boolean'],
        ];
    }
}
