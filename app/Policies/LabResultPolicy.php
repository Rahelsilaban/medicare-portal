<?php

namespace App\Policies;

use App\Models\LabResult;
use App\Models\User;
use BackedEnum;
use Illuminate\Auth\Access\Response;

class LabResultPolicy
{
    public function view(User $user, LabResult $labResult): Response
    {
        if ($this->isAdmin($user)) {
            return Response::allow();
        }

        if ($user->patient !== null && $user->patient->id === $labResult->patient_id) {
            return Response::allow();
        }

        if ($user->doctor !== null && $labResult->medicalRecord?->doctor_id === $user->doctor->id) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    private function isAdmin(User $user): bool
    {
        $role = $user->role instanceof BackedEnum ? $user->role->value : $user->role;

        return $role === 'admin';
    }
}
