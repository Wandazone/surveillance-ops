<?php

namespace App\Http\Requests;

use App\Models\Incident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SendIncidentEmailRequest extends FormRequest
{
    /** @var list<string> */
    protected array $parsedTo = [];

    /** @var list<string> */
    protected array $parsedCc = [];

    public function authorize(): bool
    {
        $incident = $this->route('incident');

        return $incident instanceof Incident
            && $this->user()?->can('exportChronologyPdf', $incident) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'to' => ['required', 'string', 'max:2000'],
            'cc' => ['nullable', 'string', 'max:2000'],
            'intro_notes' => ['nullable', 'string', 'max:2000'],
            'attach_pdf' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $to = $this->splitEmails((string) $this->input('to', ''));
            $cc = $this->splitEmails((string) $this->input('cc', ''));

            if (count($to) === 0) {
                $v->errors()->add('to', 'Minimal satu alamat email tujuan harus diisi.');

                return;
            }

            if (count($to) > 20) {
                $v->errors()->add('to', 'Maksimal 20 alamat email tujuan per pengiriman.');
            }

            foreach ($to as $email) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $v->errors()->add('to', "Format alamat email tujuan tidak valid: {$email}");
                    break;
                }
            }

            if (count($cc) > 20) {
                $v->errors()->add('cc', 'Maksimal 20 alamat email CC per pengiriman.');
            }

            foreach ($cc as $email) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $v->errors()->add('cc', "Format alamat email CC tidak valid: {$email}");
                    break;
                }
            }

            $this->parsedTo = $to;
            $this->parsedCc = $cc;
        });
    }

    /**
     * @return list<string>
     */
    public function toEmails(): array
    {
        return $this->parsedTo;
    }

    /**
     * @return list<string>
     */
    public function ccEmails(): array
    {
        return $this->parsedCc;
    }

    /**
     * @return list<string>
     */
    protected function splitEmails(string $raw): array
    {
        $parts = preg_split('/[\s,;]+/', trim($raw)) ?: [];
        $clean = array_values(array_unique(array_filter(
            array_map(fn (string $s): string => strtolower(trim($s)), $parts),
            fn (string $s): bool => $s !== ''
        )));

        return $clean;
    }
}
