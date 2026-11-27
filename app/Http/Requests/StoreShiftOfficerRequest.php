<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShiftOfficerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('shifts.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'shift_team_id' => ['required', 'exists:shift_teams,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'employee_code' => ['nullable', 'string', 'max:50', 'unique:shift_officers,employee_code'],
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
