<?php

namespace App\Http\Requests;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateIncidentStatusRequest extends FormRequest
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
            'status' => ['required', new Enum(IncidentStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'resolution_notes' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(function () {
                    if ($this->input('status') !== IncidentStatus::CLOSED->value) {
                        return false;
                    }
                    $incident = $this->route('incident');
                    $hasExistingResolution = $incident instanceof Incident && ! empty($incident->resolution_notes);

                    return ! $hasExistingResolution && empty($this->input('notes')) && empty($this->input('resolution_notes'));
                }),
            ],
            'evidence_items_json' => ['nullable', 'string'],
            'evidence_photos' => ['nullable', 'array'],
            'evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_captions' => ['nullable', 'array'],
            'evidence_captions.*' => ['nullable', 'string', 'max:255'],
        ];
    }
}
