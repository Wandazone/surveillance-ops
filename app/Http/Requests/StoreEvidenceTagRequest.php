<?php

namespace App\Http\Requests;

use App\Models\Incident;
use App\Models\IncidentEvidenceTag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEvidenceTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        $incident = $this->route('incident');

        return $incident instanceof Incident
            && $this->user()?->can('manageEvidence', $incident) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'timestamp_seconds' => ['required', 'numeric', 'min:0', 'max:864000'],
            'label' => ['required', 'string', 'max:200'],
            'color' => ['nullable', 'string', Rule::in(IncidentEvidenceTag::ALLOWED_COLORS)],
        ];
    }
}
