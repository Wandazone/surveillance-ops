<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Supervisor/Admin correction of an existing handover record.
 * A written reason is mandatory because the change is audited.
 */
class CorrectHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('shift-handovers.correct') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'actual_take_time' => ['nullable', 'date', 'before_or_equal:now'],
            'operational_notes' => ['nullable', 'string', 'max:5000'],
            'outstanding_notes' => ['nullable', 'string', 'max:5000'],
            'receiver_notes' => ['nullable', 'string', 'max:2000'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan koreksi wajib diisi dan tercatat pada audit trail.',
            'reason.min' => 'Alasan koreksi minimal 10 karakter.',
            'actual_take_time.before_or_equal' => 'Waktu aktual take over hasil koreksi tidak boleh melewati waktu sekarang.',
        ];
    }
}
