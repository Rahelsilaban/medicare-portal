<?php

namespace App\Http\Resources;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Appointment
 */
class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'doctor' => $this->whenLoaded('doctor', fn () => [
                'id' => $this->doctor->id,
                'name' => $this->doctor->user?->name,
                'specialization' => $this->doctor->specialization?->name,
            ]),
            'slot_start' => $this->slot_start->format('Y-m-d H:i:s'),
            'slot_end' => $this->slot_end->format('Y-m-d H:i:s'),
            'status' => $this->status->value,
            'queue_number' => $this->queue_number,
            'complaint' => $this->complaint,
            'cancelled_at' => $this->cancelled_at?->format('Y-m-d H:i:s'),
        ];
    }
}
