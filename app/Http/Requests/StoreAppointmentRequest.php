<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Http\Requests\RescheduleAppointmentRequest;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dijaga middleware auth, verified, role:patient
    }

    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', Rule::exists('doctors', 'id')->where('is_active', true)],
            'slot_start' => [
                'required',
                'date_format:Y-m-d H:i:s',
                'after:now',
                'before:'.now()->addDays(31)->startOfDay()->toDateTimeString(),
            ],
            'complaint' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'slot_start.after' => 'Slot sudah lewat.',
            'slot_start.before' => 'Slot maksimal 30 hari dari hari ini.',
        ];
    }
}