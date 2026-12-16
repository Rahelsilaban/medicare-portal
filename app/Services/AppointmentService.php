<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;

class AppointmentService
{
    public function __construct(private readonly SlotService $slotService) {}

    public function book(Patient $patient, Doctor $doctor, CarbonImmutable $slotStart, ?string $complaint): Appointment
    {
        $slot = $this->findSlot($doctor, $slotStart);

        try {
            return Appointment::query()->create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'slot_start' => $slot['start_at'],
                'slot_end' => $slot['end_at'],
                'slot_lock' => $slot['start_at'],
                'appointment_date' => $slotStart->toDateString(),
                'status' => AppointmentStatus::Booked,
                'complaint' => $complaint,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new SlotUnavailableException('Slot baru saja dipesan pasien lain.');
        }
    }

    public function reschedule(Appointment $appointment, CarbonImmutable $newStart): Appointment
    {
        $slot = $this->findSlot($appointment->doctor, $newStart);

        try {
            $appointment->update([
                'slot_start' => $slot['start_at'],
                'slot_end' => $slot['end_at'],
                'slot_lock' => $slot['start_at'],
                'appointment_date' => $newStart->toDateString(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new SlotUnavailableException('Slot baru saja dipesan pasien lain.');
        }

        return $appointment;
    }

    public function cancel(Appointment $appointment): Appointment
    {
        $appointment->update([
            'status' => AppointmentStatus::Cancelled,
            'slot_lock' => null,
            'cancelled_at' => now(),
        ]);

        return $appointment;
    }

    /**
     * @return array{start: string, end: string, start_at: string, end_at: string}
     */
    private function findSlot(Doctor $doctor, CarbonImmutable $slotStart): array
    {
        $slot = collect($this->slotService->availableSlots($doctor, $slotStart))
            ->firstWhere('start_at', $slotStart->format('Y-m-d H:i:s'));

        if ($slot === null) {
            throw new SlotUnavailableException('Slot tidak tersedia.');
        }

        return $slot;
    }
}
