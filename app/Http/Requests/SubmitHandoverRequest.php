<?php

namespace App\Http\Requests;

use App\Enums\OperationalReadinessItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The single HandOver Shift form: identity comes from the signed-in account,
 * team is chosen from the master, and the actual time is recorded.
 */
class SubmitHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('shift-handovers.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'team_id' => [
                'required',
                Rule::exists('shift_teams', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'actual_take_time' => ['nullable', 'date', 'before_or_equal:now'],
            'current_schedule_id' => ['nullable', 'exists:shift_schedules,id'],
            'operational_notes' => ['nullable', 'string', 'max:5000'],
            'outstanding_notes' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'receiver_notes' => ['nullable', 'string', 'max:2000'],
        ];

        foreach (OperationalReadinessItem::cases() as $item) {
            $rules["readiness.{$item->value}.status"] = ['required', Rule::in(['ready', 'attention', 'not_checked'])];
            $rules["readiness.{$item->value}.notes"] = ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'team_id.required' => 'Pilih team operasional (Team A, B, C, atau D) sebelum melakukan take over.',
            'team_id.exists' => 'Team yang dipilih tidak tersedia pada master team.',
            'actual_take_time.before_or_equal' => 'Waktu aktual take over tidak boleh melewati waktu sekarang.',
        ];
    }
}
