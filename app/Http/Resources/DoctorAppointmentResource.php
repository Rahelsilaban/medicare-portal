<?php

namespace App\Http\Resources;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Appointment
 */
class DoctorAppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slot_start' => $this->slot_start->format('Y-m-d H:i:s'),
            'slot_end' => $this->slot_end->format('Y-m-d H:i:s'),
            'status' => $this->status->value,
            'queue_number' => $this->queue_number,
            'complaint' => $this->complaint,
            'patient' => $this->whenLoaded('patient', fn () => [
                'name' => $this->patient->user?->name,
                'medical_record_no' => $this->patient->medical_record_no,
            ]),
            'has_record' => (bool) ($this->medical_record_exists ?? false),
        ];
    }
}
