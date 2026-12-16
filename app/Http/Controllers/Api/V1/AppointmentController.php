<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RescheduleAppointmentRequest;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Services\AppointmentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AppointmentController extends Controller
{
    private const RELATIONS = ['doctor.user:id,name', 'doctor.specialization:id,name'];

    public function __construct(private readonly AppointmentService $appointmentService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $appointments = $this->patientOf($request)
            ->appointments()
            ->with(self::RELATIONS)
            ->latest('slot_start')
            ->paginate(15);

        return AppointmentResource::collection($appointments);
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $patient = $this->patientOf($request);
        $doctor = Doctor::query()->findOrFail($request->validated('doctor_id'));
        $slotStart = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $request->validated('slot_start'));

        $appointment = $this->appointmentService->book(
            $patient,
            $doctor,
            $slotStart,
            $request->validated('complaint'),
        );

        return AppointmentResource::make($appointment->load(self::RELATIONS))
            ->response()
            ->setStatusCode(201);
    }

    public function cancel(Appointment $appointment): AppointmentResource
    {
        Gate::authorize('cancel', $appointment);

        $this->appointmentService->cancel($appointment);

        return AppointmentResource::make($appointment->load(self::RELATIONS));
    }

    private function patientOf(Request $request): Patient
    {
        $patient = $request->user()->patient;

        abort_if($patient === null, 403, 'Profil pasien belum ada.');

        return $patient;
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment): AppointmentResource
    {
        Gate::authorize('reschedule', $appointment);

        $newStart = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $request->validated('slot_start'));

        $this->appointmentService->reschedule($appointment, $newStart);

        return AppointmentResource::make($appointment->load(self::RELATIONS));
    }
}
