<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DoctorAppointmentResource;
use App\Models\Appointment;
use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DoctorAppointmentController extends Controller
{
    private const RELATIONS = [
        'patient:id,user_id,medical_record_no',
        'patient.user:id,name',
    ];

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $doctor = $this->doctorOf($request);

        $date = $validated['date'] ?? today()->toDateString();

        $appointments = Appointment::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $date)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->with(self::RELATIONS)
            ->withExists('medicalRecord')
            ->orderBy('slot_start')
            ->get();

        return DoctorAppointmentResource::collection($appointments);
    }

    public function start(Appointment $appointment): DoctorAppointmentResource
    {
        Gate::authorize('start', $appointment);

        $appointment->update([
            'status' => AppointmentStatus::InProgress,
        ]);

        return DoctorAppointmentResource::make(
            $appointment->load(self::RELATIONS)
        );
    }

    private function doctorOf(Request $request): Doctor
    {
        $doctor = $request->user()->doctor;

        abort_if(
            $doctor === null,
            403,
            'Profil dokter belum ada.'
        );

        return $doctor;
    }
}
