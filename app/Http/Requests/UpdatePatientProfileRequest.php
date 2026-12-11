<?php

namespace App\Http\Requests;

use App\Models\Patient;
use App\Support\BlindIndex;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePatientProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi lewat PatientPolicy di controller
    }

    public function rules(): array
    {
        $patientId = $this->user()->patient?->id;

        return [
            'name' => ['sometimes', 'string', 'max:100'],
            'phone' => ['sometimes', 'regex:/^08\d{8,11}$/'],
            'nik' => ['sometimes', 'bail', 'digits:16', function (string $attribute, mixed $value, Closure $fail) use ($patientId) {
                $taken = Patient::where('nik_hash', BlindIndex::nik($value))
                    ->when($patientId, fn ($q) => $q->whereKeyNot($patientId))
                    ->exists();

                if ($taken) {
                    $fail('NIK sudah terdaftar.');
                }
            }],
            'birth_date' => ['sometimes', 'date', 'before:today'],
            'gender' => ['sometimes', 'in:male,female'],
            'address' => ['sometimes', 'string', 'max:500'],
            'blood_type' => ['sometimes', 'nullable', 'in:A,B,AB,O'],
        ];
    }
}
