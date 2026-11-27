<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShiftScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('shifts.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'shift_date' => ['required', 'date'],
            'shift_team_id' => ['required', 'exists:shift_teams,id'],
            'shift_officer_id' => [
                'required',
                Rule::exists('shift_officers', 'id')->where(fn ($query) => $query
                    ->where('shift_team_id', $this->input('shift_team_id'))
                    ->where('is_active', true)),
            ],
            'scheduled_take_time' => ['required', 'date'],
            'scheduled_end_time' => ['required', 'date', 'after:scheduled_take_time'],
            'status' => ['sometimes', Rule::in(['scheduled', 'active', 'completed'])],
        ];
    }
}
