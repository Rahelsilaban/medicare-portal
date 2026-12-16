<?php

namespace App\Policies;

use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MedicalRecordPolicy
{
    public function view(User $user, MedicalRecord $record): Response
    {
        $isOwner = $user->patient !== null && $user->patient->id === $record->patient_id;
        $isAuthor = $user->doctor !== null && $user->doctor->id === $record->doctor_id;

        return $isOwner || $isAuthor ? Response::allow() : Response::denyAsNotFound();
    }
}
