<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // kepemilikan dan batas waktu dicek di AppointmentPolicy
    }

    public function rules(): array
    {
        return [
            'slot_start' => [
                'required',
                'date_format:Y-m-d H:i:s',
                'after:now',
                'before:'.now()->addDays(31)->startOfDay()->toDateTimeString(),
            ],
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
