<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AppointmentPolicy
{
    // ===== Pasien =====

    public function cancel(User $user, Appointment $appointment): Response
    {
        return $this->canChange($user, $appointment, 'dibatalkan');
    }

    public function reschedule(User $user, Appointment $appointment): Response
    {
        return $this->canChange($user, $appointment, 'dijadwal ulang');
    }

    // ===== Dokter =====

    public function start(User $user, Appointment $appointment): Response
    {
        if (! $this->isTreatingDoctor($user, $appointment)) {
            return Response::denyAsNotFound();
        }

        // TODO M5: setelah check-in admin ada, hanya izinkan CheckedIn.
        if (! in_array($appointment->status, [AppointmentStatus::Booked, AppointmentStatus::CheckedIn], true)) {
            return Response::deny('Pemeriksaan untuk janji ini tidak bisa dimulai.');
        }

        if (! $appointment->appointment_date->isToday()) {
            return Response::deny('Pemeriksaan hanya bisa dimulai pada hari janji.');
        }

        return Response::allow();
    }

    public function record(User $user, Appointment $appointment): Response
    {
        if (! $this->isTreatingDoctor($user, $appointment)) {
            return Response::denyAsNotFound();
        }

        if ($appointment->status !== AppointmentStatus::InProgress) {
            return Response::deny('Rekam medis hanya bisa diisi saat pemeriksaan berlangsung.');
        }

        return Response::allow();
    }

    // ===== Helper =====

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

    private function isTreatingDoctor(User $user, Appointment $appointment): bool
    {
        $doctor = $user->doctor;

        return $doctor !== null && $doctor->id === $appointment->doctor_id;
    }
}
