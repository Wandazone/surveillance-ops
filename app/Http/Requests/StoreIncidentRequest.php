<?php

namespace App\Http\Requests;

use App\Enums\FootageAvailability;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('incidents.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'incident_type' => ['required', 'string', Rule::in(IncidentType::activeValues())],
            'severity' => ['required', new Enum(IncidentSeverity::class)],
            'location_id' => ['nullable', 'exists:locations,id'],
            'equipment_reference' => ['nullable', 'string', 'max:120'],
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'occurred_at' => ['nullable', 'date'],
            'footage_availability' => ['nullable', new Enum(FootageAvailability::class)],
            'footage_storage_location' => ['nullable', 'string', 'max:255'],
            'footage_reference' => ['nullable', 'string', 'max:255'],
            'footage_time_range' => ['nullable', 'string', 'max:255'],
            'evidence_items_json' => ['nullable', 'string'],
            'evidence_photos' => ['nullable', 'array'],
            'evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_captions' => ['nullable', 'array'],
            'evidence_captions.*' => ['nullable', 'string', 'max:255'],
        ];
    }
}
