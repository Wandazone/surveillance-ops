<?php

namespace App\Http\Requests;

use App\Enums\OperationalReadinessItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIntegratedHandoverReadinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('shift-handovers.submit') ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'operational_notes' => ['nullable', 'string', 'max:5000'],
        ];

        foreach (OperationalReadinessItem::cases() as $item) {
            $rules["readiness.{$item->value}.status"] = ['required', Rule::in(['ready', 'attention', 'not_checked'])];
            $rules["readiness.{$item->value}.notes"] = ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }
}
