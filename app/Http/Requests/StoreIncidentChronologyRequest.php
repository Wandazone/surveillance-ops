<?php

namespace App\Http\Requests;

use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncidentChronologyRequest extends FormRequest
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
            'evidence_id' => ['nullable', 'integer', 'exists:incident_evidences,id'],
            'event_time' => ['required', 'date'],
            'camera_or_location' => ['nullable', 'string', 'max:150'],
            'action_tag' => ['nullable', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:5000'],
            'include_in_pdf' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
