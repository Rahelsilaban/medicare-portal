<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MedicalRecordTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-12-14';

    private Doctor $doctor;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::MONDAY.' 07:30:00'));

        $this->doctor = Doctor::factory()->create();
        $this->patient = Patient::factory()
            ->for(User::factory()->state(['role' => 'patient']))
            ->create();
    }

    private function appointment(array $attributes = []): Appointment
    {
        $start = CarbonImmutable::parse(($attributes['appointment_date'] ?? self::MONDAY).' 08:00:00');

        return Appointment::factory()->create(array_merge([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'slot_start' => $start,
            'slot_end' => $start->addMinutes(30),
            'slot_lock' => $start,
            'appointment_date' => $start->toDateString(),
            'complaint' => 'Batuk 3 hari',
        ], $attributes));
    }

    private function actingAsDoctor(?Doctor $doctor = null): void
    {
        Sanctum::actingAs(($doctor ?? $this->doctor)->user);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'diagnosis' => 'ISPA ringan',
            'icd10_code' => 'J06.9',
            'notes' => 'Istirahat cukup, banyak minum air.',
            'prescription' => [
                ['drug_name' => 'Paracetamol 500 mg', 'dosage' => '1 tablet', 'frequency' => '3x sehari', 'duration_days' => 3],
                ['drug_name' => 'Ambroxol 30 mg', 'dosage' => '1 tablet', 'frequency' => '3x sehari', 'duration_days' => 5],
            ],
        ], $overrides);
    }

    private function start(Appointment $appointment): TestResponse
    {
        return $this->patchJson("/api/v1/doctor/appointments/{$appointment->id}/start");
    }

    private function record(Appointment $appointment, array $payload): TestResponse
    {
        return $this->postJson("/api/v1/doctor/appointments/{$appointment->id}/record", $payload);
    }

    #[Test]
    public function doctor_sees_today_appointments_without_sensitive_data(): void
    {
        $this->appointment();
        $this->appointment([
            'slot_start' => self::MONDAY.' 09:00:00',
            'slot_end' => self::MONDAY.' 09:30:00',
            'slot_lock' => null,
            'status' => 'cancelled',
        ]);
        $this->actingAsDoctor();

        $this->getJson('/api/v1/doctor/appointments?date='.self::MONDAY)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.patient.name', $this->patient->user->name)
            ->assertJsonPath('data.0.patient.medical_record_no', $this->patient->medical_record_no)
            ->assertJsonPath('data.0.complaint', 'Batuk 3 hari')
            ->assertJsonPath('data.0.has_record', false)
            ->assertJsonMissingPath('data.0.patient.nik')
            ->assertJsonMissingPath('data.0.patient.address');
    }

    #[Test]
    public function doctor_can_start_today_appointment(): void
    {
        $appointment = $this->appointment();
        $this->actingAsDoctor();

        $this->start($appointment)
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress');
    }

    #[Test]
    public function appointment_on_another_day_cannot_be_started(): void
    {
        $appointment = $this->appointment(['appointment_date' => '2026-12-15']);
        $this->actingAsDoctor();

        $this->start($appointment)->assertForbidden();
    }

    #[Test]
    public function other_doctor_gets_404(): void
    {
        $appointment = $this->appointment();
        $this->actingAsDoctor(Doctor::factory()->create());

        $this->start($appointment)->assertNotFound();
        $this->record($appointment, $this->payload())->assertNotFound();
    }

    #[Test]
    public function doctor_records_visit_with_prescription_in_one_transaction(): void
    {
        $appointment = $this->appointment();
        $this->actingAsDoctor();
        $this->start($appointment)->assertOk();

        $this->record($appointment, $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.diagnosis', 'ISPA ringan')
            ->assertJsonPath('data.icd10_code', 'J06.9')
            ->assertJsonCount(2, 'data.prescriptions.0.items')
            ->assertJsonPath('data.prescriptions.0.items.0.drug_name', 'Paracetamol 500 mg');

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'done']);
        $this->assertDatabaseHas('medical_records', [
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
        ]);
        $this->assertDatabaseCount('prescriptions', 1);
        $this->assertDatabaseCount('prescription_items', 2);

        // diagnosis tersimpan terenkripsi
        $this->assertDatabaseMissing('medical_records', ['diagnosis' => 'ISPA ringan']);
    }

    #[Test]
    public function record_without_prescription_creates_no_prescription(): void
    {
        $appointment = $this->appointment();
        $this->actingAsDoctor();
        $this->start($appointment)->assertOk();

        $this->record($appointment, $this->payload(['prescription' => []]))->assertCreated();

        $this->assertDatabaseCount('prescriptions', 0);
    }

    #[Test]
    public function record_requires_in_progress_and_cannot_be_saved_twice(): void
    {
        $appointment = $this->appointment();
        $this->actingAsDoctor();

        $this->record($appointment, $this->payload())->assertForbidden(); // masih booked

        $this->start($appointment)->assertOk();
        $this->record($appointment, $this->payload())->assertCreated();
        $this->record($appointment, $this->payload())->assertForbidden(); // sudah done

        $this->assertDatabaseCount('medical_records', 1);
    }

    #[Test]
    public function icd10_code_is_validated_and_uppercased(): void
    {
        $appointment = $this->appointment();
        $this->actingAsDoctor();
        $this->start($appointment)->assertOk();

        $this->record($appointment, $this->payload(['icd10_code' => 'abc']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('icd10_code');

        $this->record($appointment, $this->payload(['icd10_code' => ' j06.9 ']))
            ->assertCreated()
            ->assertJsonPath('data.icd10_code', 'J06.9');
    }

    #[Test]
    public function prescription_item_fields_are_required(): void
    {
        $appointment = $this->appointment();
        $this->actingAsDoctor();
        $this->start($appointment)->assertOk();

        $this->record($appointment, $this->payload(['prescription' => [['drug_name' => 'Paracetamol']]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prescription.0.dosage', 'prescription.0.frequency', 'prescription.0.duration_days']);

        $this->assertDatabaseCount('medical_records', 0);
    }

    #[Test]
    public function patient_sees_only_own_visits(): void
    {
        $record = MedicalRecord::factory()->create(['appointment_id' => $this->appointment()->id]);
        Sanctum::actingAs($this->patient->user);

        $this->getJson('/api/v1/patient/visits')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.visited_at', self::MONDAY.' 08:00:00');

        $this->getJson("/api/v1/patient/visits/{$record->id}")
            ->assertOk()
            ->assertJsonPath('data.diagnosis', 'ISPA ringan');

        $other = Patient::factory()->for(User::factory()->state(['role' => 'patient']))->create();
        Sanctum::actingAs($other->user);

        $this->getJson('/api/v1/patient/visits')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/patient/visits/{$record->id}")->assertNotFound();
    }

    #[Test]
    public function roles_cannot_use_each_others_endpoints(): void
    {
        $appointment = $this->appointment();

        Sanctum::actingAs($this->patient->user);
        $this->getJson('/api/v1/doctor/appointments')->assertForbidden();
        $this->start($appointment)->assertForbidden();

        $this->actingAsDoctor();
        $this->getJson('/api/v1/patient/visits')->assertForbidden();
    }
}
