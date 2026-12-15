<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AppointmentPolicy
{
    public function cancel(User $user, Appointment $appointment): Response
    {
        return $this->canChange($user, $appointment, 'dibatalkan');
    }

    public function reschedule(User $user, Appointment $appointment): Response
    {
        return $this->canChange($user, $appointment, 'dijadwal ulang');
    }

    private function canChange(User $user, Appointment $appointment, string $action): Response
    {
        $patient = $user->patient;

        if ($patient === null || $patient->id !== $appointment->patient_id) {
            return Response::denyAsNotFound();
        }

        if ($appointment->status !== AppointmentStatus::Booked) {
            return Response::deny("Janji ini tidak bisa {$action}.");
        }

        $cutoff = (int) config('medicare.booking.change_cutoff_minutes', 120);

        if (now()->addMinutes($cutoff)->greaterThan($appointment->slot_start)) {
            $hours = intdiv($cutoff, 60);

            return Response::deny("Janji hanya bisa {$action} paling lambat {$hours} jam sebelum jadwal.");
        }

        return Response::allow();
    }
}