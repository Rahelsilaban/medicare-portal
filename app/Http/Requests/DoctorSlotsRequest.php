<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DoctorSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.now()->addDays(30)->toDateString(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'date.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
            'date.before_or_equal' => 'Tanggal maksimal 30 hari dari hari ini.',
        ];
    }
}
