<?php

namespace App\Http\Requests;

use App\Enums\StakeholderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateStakeholderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('incidents.update') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(StakeholderStatus::class)],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'pic_contact' => ['nullable', 'string', 'max:150'],
            'escalated_at' => ['nullable', 'date'],
            'acknowledged_at' => ['nullable', 'date'],
            'action_summary' => ['nullable', 'string', 'max:2000'],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
            'resolved_at' => ['nullable', 'date'],
            'attachment_url' => ['nullable', 'string', 'max:255'],
            'stakeholder_evidence_items_json' => ['nullable', 'string'],
            'stakeholder_evidence_photos' => ['nullable', 'array'],
            'stakeholder_evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'stakeholder_evidence_captions' => ['nullable', 'array'],
            'stakeholder_evidence_captions.*' => ['nullable', 'string', 'max:255'],
        ];
    }
}
