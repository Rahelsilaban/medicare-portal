<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMedicalRecordRequest;
use App\Http\Resources\VisitResource;
use App\Models\Appointment;
use App\Services\MedicalRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class MedicalRecordController extends Controller
{
    public function __construct(private readonly MedicalRecordService $medicalRecordService) {}

    public function store(StoreMedicalRecordRequest $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('record', $appointment);

        $record = $this->medicalRecordService->record($appointment, $request->validated());

        return VisitResource::make($record->load([
            'appointment:id,slot_start',
            'doctor.user:id,name',
            'doctor.specialization:id,name',
            'prescriptions.items',
        ]))->response()->setStatusCode(201);
    }
}
