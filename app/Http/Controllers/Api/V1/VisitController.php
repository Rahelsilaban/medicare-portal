<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\VisitResource;
use App\Models\MedicalRecord;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class VisitController extends Controller
{
    private const RELATIONS = [
        'appointment:id,slot_start',
        'doctor.user:id,name',
        'doctor.specialization:id,name',
    ];

    public function index(Request $request): AnonymousResourceCollection
    {
        $visits = $this->patientOf($request)
            ->medicalRecords()
            ->with(self::RELATIONS)
            ->latest()
            ->paginate(15);

        return VisitResource::collection($visits);
    }

    public function show(MedicalRecord $medicalRecord): VisitResource
    {
        Gate::authorize('view', $medicalRecord);

        return VisitResource::make(
            $medicalRecord->load([
                ...self::RELATIONS,
                'prescriptions.items',
                'labResults',
            ])
        );
    }

    private function patientOf(Request $request): Patient
    {
        $patient = $request->user()->patient;

        abort_if($patient === null, 403, 'Profil pasien belum ada.');

        return $patient;
    }
}
