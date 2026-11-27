<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShiftHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('shift-handovers.create') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('outgoing_notes') && ! $this->filled('notes')) {
            $this->merge(['notes' => $this->input('outgoing_notes')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from_shift_id' => ['nullable', 'exists:shifts,id'],
            'to_shift_id' => ['nullable', 'exists:shifts,id'],
            'shift_date' => ['nullable', 'date'],
            // Identity comes from the shift roster/master, referenced by ID.
            'outgoing_officer_id' => ['nullable', 'exists:shift_officers,id'],
            'outgoing_team_id' => ['nullable', 'exists:shift_teams,id'],
            'incoming_officer_id' => [
                'nullable',
                Rule::exists('shift_officers', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'incoming_team_id' => ['nullable', 'exists:shift_teams,id'],
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['nullable'],
            'notes' => ['nullable', 'string'],
            'outgoing_notes' => ['nullable', 'string'],
        ];
    }
}
