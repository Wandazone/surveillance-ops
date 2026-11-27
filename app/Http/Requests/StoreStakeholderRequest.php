<?php

namespace App\Http\Requests;

use App\Enums\StakeholderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreStakeholderRequest extends FormRequest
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
            'department' => ['required', 'string', 'max:100'],
            'department_description' => ['nullable', 'string', 'max:255'],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'pic_contact' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', new Enum(StakeholderStatus::class)],
            'action_summary' => ['nullable', 'string', 'max:2000'],
            'attachment_url' => ['nullable', 'string', 'max:255'],
            'add_stakeholder_evidence_items_json' => ['nullable', 'string'],
            'add_stakeholder_evidence_photos' => ['nullable', 'array'],
            'add_stakeholder_evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'add_stakeholder_evidence_captions' => ['nullable', 'array'],
            'add_stakeholder_evidence_captions.*' => ['nullable', 'string', 'max:255'],
        ];
    }
}
