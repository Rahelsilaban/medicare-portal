<?php

namespace App\Http\Controllers\Api\V1\Patient;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePatientProfileRequest;
use App\Http\Resources\PatientProfileResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProfileController extends Controller
{
    public function show(Request $request): PatientProfileResource
    {
        $patient = $request->user()->patient()->firstOrFail();
        Gate::authorize('view', $patient);

        // TODO M5: catat audit_logs aksi 'view' di sini

        return new PatientProfileResource($patient->load('user'));
    }

    public function update(UpdatePatientProfileRequest $request): PatientProfileResource
    {
        $user = $request->user();
        $patient = $user->patient()->firstOrFail();
        Gate::authorize('update', $patient);

        $data = $request->validated();

        DB::transaction(function () use ($user, $patient, $data) {
            $user->forceFill(Arr::only($data, ['name', 'phone']))->save();
            $patient->fill(Arr::except($data, ['name', 'phone']))->save();
        });

        return new PatientProfileResource($patient->fresh()->load('user'));
    }
}
