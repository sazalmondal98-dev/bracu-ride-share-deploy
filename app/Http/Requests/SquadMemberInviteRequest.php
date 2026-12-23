<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SquadMemberInviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'buddy_id' => ['nullable', 'integer', 'exists:buddies,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'member_name' => ['nullable', 'string', 'max:120'],
            'member_phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if (!$this->filled('buddy_id') && !$this->filled('user_id') && !$this->filled('member_name')) {
                $v->errors()->add('member_name', 'Select a trusted buddy, a BRACU peer, or enter a member name to invite.');
            }
        });
    }
}
