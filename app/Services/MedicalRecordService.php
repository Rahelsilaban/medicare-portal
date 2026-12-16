<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\MedicalRecord;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class MedicalRecordService
{
    /**
     * @param  array{diagnosis: string, icd10_code?: ?string, notes?: ?string, prescription?: list<array<string, mixed>>}  $data
     */
    public function record(Appointment $appointment, array $data): MedicalRecord
    {
        try {
            return DB::transaction(function () use ($appointment, $data) {
                $record = MedicalRecord::query()->create([
                    'appointment_id' => $appointment->id,
                    'patient_id' => $appointment->patient_id,
                    'doctor_id' => $appointment->doctor_id,
                    'diagnosis' => $data['diagnosis'],
                    'icd10_code' => $data['icd10_code'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);

                $items = $data['prescription'] ?? [];

                if ($items !== []) {
                    $prescription = $record->prescriptions()->create(['issued_at' => now()]);
                    $prescription->items()->createMany($items);
                }

                $appointment->update(['status' => AppointmentStatus::Done]);

                return $record;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ConflictHttpException('Rekam medis untuk janji ini sudah ada.');
        }
    }
}
