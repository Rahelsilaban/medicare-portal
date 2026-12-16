<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dicek di AppointmentPolicy::record
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('icd10_code')) {
            $this->merge(['icd10_code' => strtoupper(trim((string) $this->input('icd10_code')))]);
        }
    }

    public function rules(): array
    {
        return [
            'diagnosis' => ['required', 'string', 'max:2000'],
            'icd10_code' => ['nullable', 'string', 'regex:/^[A-Z][0-9]{2}(\.[0-9A-Z]{1,4})?$/'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'prescription' => ['nullable', 'array', 'max:20'],
            'prescription.*.drug_name' => ['required', 'string', 'max:255'],
            'prescription.*.dosage' => ['required', 'string', 'max:100'],
            'prescription.*.frequency' => ['required', 'string', 'max:100'],
            'prescription.*.duration_days' => ['required', 'integer', 'min:1', 'max:365'],
        ];
    }

    public function messages(): array
    {
        return [
            'icd10_code.regex' => 'Format kode ICD-10 tidak valid, contoh: J06.9.',
        ];
    }
}
