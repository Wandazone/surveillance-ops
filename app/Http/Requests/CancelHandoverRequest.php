<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cancelling or removing a handover record requires a documented reason so the
 * audit trail explains why operational history changed.
 */
class CancelHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('shift-handovers.delete') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan wajib diisi agar perubahan histori dapat dipertanggungjawabkan.',
            'reason.min' => 'Alasan minimal 10 karakter.',
        ];
    }
}
