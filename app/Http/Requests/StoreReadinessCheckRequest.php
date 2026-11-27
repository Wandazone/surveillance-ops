<?php

namespace App\Http\Requests;

use App\Enums\ReadinessCheckItem;
use App\Enums\ReadinessItemStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReadinessCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('readiness-checks.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'shift_date' => ['nullable', 'date'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'checked_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array'],
        ];

        $validStatuses = array_map(fn (ReadinessItemStatus $s) => $s->value, ReadinessItemStatus::cases());

        foreach (ReadinessCheckItem::cases() as $item) {
            $key = $item->value;
            $rules["items.{$key}.status"] = ['required', Rule::in($validStatuses)];
            $rules["items.{$key}.issue_details"] = [
                Rule::requiredIf(fn () => in_array($this->input("items.{$key}.status"), [
                    ReadinessItemStatus::PROBLEM->value,
                    ReadinessItemStatus::UNABLE_TO_CHECK->value,
                ], true)),
                'nullable',
                'string',
                'max:1000',
            ];
            $rules["items.{$key}.action_taken"] = [
                Rule::requiredIf(fn () => in_array($this->input("items.{$key}.status"), [
                    ReadinessItemStatus::PROBLEM->value,
                    ReadinessItemStatus::UNABLE_TO_CHECK->value,
                ], true)),
                'nullable',
                'string',
                'max:1000',
            ];
            $rules["items.{$key}.incident_id"] = ['nullable', 'exists:incidents,id'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];
        foreach (ReadinessCheckItem::cases() as $item) {
            $key = $item->value;
            $label = $item->label();
            $messages["items.{$key}.issue_details.required"] = "Detail masalah untuk {$label} wajib diisi jika status Problem atau Unable to Check.";
            $messages["items.{$key}.action_taken.required"] = "Tindak lanjut untuk {$label} wajib diisi jika status Problem atau Unable to Check.";
        }

        return $messages;
    }
}
