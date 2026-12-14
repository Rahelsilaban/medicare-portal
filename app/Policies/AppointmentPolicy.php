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
        if ($user->patient?->id !== $appointment->patient_id) {
            return Response::denyAsNotFound();
        }

        if ($appointment->status !== AppointmentStatus::Booked) {
            return Response::deny('Janji ini tidak bisa dibatalkan.');
        }

        if ($appointment->slot_start->lessThanOrEqualTo(now())) {
            return Response::deny('Janji yang sudah lewat tidak bisa dibatalkan.');
        }

        return Response::allow();
    }
}