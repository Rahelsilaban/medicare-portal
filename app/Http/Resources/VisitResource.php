<?php

namespace App\Http\Resources;

use App\Models\MedicalRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MedicalRecord
 */
class VisitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'appointment_id' => $this->appointment_id,

            'visited_at' => $this->whenLoaded(
                'appointment',
                fn () => $this->appointment->slot_start->format('Y-m-d H:i:s')
            ),

            'doctor' => $this->whenLoaded('doctor', fn () => [
                'name' => $this->doctor->user?->name,
                'specialization' => $this->doctor->specialization?->name,
            ]),

            'diagnosis' => $this->diagnosis,
            'icd10_code' => $this->icd10_code,
            'notes' => $this->notes,

            'prescriptions' => $this->whenLoaded(
                'prescriptions',
                fn () => $this->prescriptions->map(fn ($prescription) => [
                    'id' => $prescription->id,
                    'issued_at' => $prescription->issued_at->format('Y-m-d H:i:s'),
                    'items' => $prescription->items->map(fn ($item) => [
                        'drug_name' => $item->drug_name,
                        'dosage' => $item->dosage,
                        'frequency' => $item->frequency,
                        'duration_days' => $item->duration_days,
                    ])->all(),
                ])->all()
            ),

            'lab_results' => LabResultResource::collection(
                $this->whenLoaded('labResults')
            ),
        ];
    }
}
