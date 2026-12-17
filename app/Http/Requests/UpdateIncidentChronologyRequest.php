<?php

namespace App\Http\Requests;

use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;

class UpdateIncidentChronologyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $incident = $this->route('incident');

        return $incident instanceof Incident
            && $this->user()?->can('manageChronology', $incident) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'evidence_id' => ['sometimes', 'nullable', 'integer', 'exists:incident_evidences,id'],
            'event_time' => ['sometimes', 'required', 'date'],
            'camera_or_location' => ['sometimes', 'nullable', 'string', 'max:150'],
            'action_tag' => ['sometimes', 'nullable', 'string', 'max:80'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'include_in_pdf' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
