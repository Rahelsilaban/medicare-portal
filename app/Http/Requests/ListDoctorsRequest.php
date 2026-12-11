<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListDoctorsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dijaga middleware auth, verified, role:patient
    }

    public function rules(): array
    {
        return [
            'specialization_id' => ['nullable', 'integer', 'exists:specializations,id'],
        ];
    }
}
