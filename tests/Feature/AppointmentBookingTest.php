<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AppointmentBookingTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-12-14';

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::MONDAY.' 07:00:00'));

        $this->doctor = Doctor::factory()->create();

        DoctorSchedule::factory()->create([
            'doctor_id' => $this->doctor->id,
        ]);
    }

    private function actingAsPatient(): Patient
    {
        $user = User::factory()->create(['role' => 'patient']);
        $patient = Patient::factory()->for($user)->create();

        Sanctum::actingAs($user);

        return $patient;
    }

    private function book(string $time): TestResponse
    {
        return $this->postJson('/api/v1/patient/appointments', [
            'doctor_id' => $this->doctor->id,
            'slot_start' => self::MONDAY.' '.$time,
            'complaint' => 'Demam 2 hari',
        ]);
    }

    #[Test]
    public function patient_can_book_an_available_slot(): void
    {
        $patient = $this->actingAsPatient();

        $this->book('08:00:00')
            ->assertCreated()
            ->assertJsonPath('data.status', 'booked')
            ->assertJsonPath('data.slot_start', self::MONDAY.' 08:00:00')
            ->assertJsonPath('data.slot_end', self::MONDAY.' 08:30:00')
            ->assertJsonPath('data.complaint', 'Demam 2 hari');

        $this->assertDatabaseHas('appointments', [
            'patient_id' => $patient->id,
            'doctor_id' => $this->doctor->id,
            'slot_lock' => self::MONDAY.' 08:00:00',
            'appointment_date' => self::MONDAY.' 00:00:00',
            'status' => 'booked',
        ]);

        $this->assertDatabaseMissing('appointments', [
            'complaint' => 'Demam 2 hari',
        ]);
    }

    #[Test]
    public function booked_slot_disappears_from_available_slots(): void
    {
        $this->actingAsPatient();
        $this->book('08:00:00')->assertCreated();

        $this->getJson("/api/v1/doctors/{$this->doctor->id}/slots?date=".self::MONDAY)
            ->assertOk()
            ->assertJsonCount(7, 'data.slots')
            ->assertJsonPath('data.slots.0.start', '08:30');
    }

    #[Test]
    public function same_slot_cannot_be_booked_twice(): void
    {
        $this->actingAsPatient();
        $this->book('08:00:00')->assertCreated();

        $this->actingAsPatient();
        $this->book('08:00:00')->assertStatus(409);

        $this->assertDatabaseCount('appointments', 1);
    }

    #[Test]
    public function database_rejects_duplicate_slot_lock(): void
    {
        Appointment::factory()->create([
            'doctor_id' => $this->doctor->id,
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Appointment::factory()->create([
            'doctor_id' => $this->doctor->id,
        ]);
    }

    #[Test]
    public function slot_outside_schedule_is_rejected(): void
    {
        $this->actingAsPatient();

        $this->book('08:10:00')->assertStatus(409);
        $this->book('13:00:00')->assertStatus(409);

        $this->assertDatabaseCount('appointments', 0);
    }

    #[Test]
    public function past_slot_returns_422(): void
    {
        $this->travelTo(Carbon::parse(self::MONDAY.' 09:10:00'));
        $this->actingAsPatient();

        $this->book('08:00:00')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slot_start');
    }

    #[Test]
    public function cancelled_slot_can_be_booked_again(): void
    {
        $this->actingAsPatient();

        $id = $this->book('10:00:00')
            ->assertCreated()
            ->json('data.id');

        $this->patchJson("/api/v1/patient/appointments/{$id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('appointments', [
            'id' => $id,
            'slot_lock' => null,
        ]);

        $this->actingAsPatient();
        $this->book('10:00:00')->assertCreated();

        $this->assertDatabaseCount('appointments', 2);
    }

    #[Test]
    public function other_patient_cannot_cancel_appointment(): void
    {
        $this->actingAsPatient();

        $id = $this->book('08:00:00')
            ->assertCreated()
            ->json('data.id');

        $this->actingAsPatient();

        $this->patchJson("/api/v1/patient/appointments/{$id}/cancel")
            ->assertNotFound();

        $this->assertDatabaseHas('appointments', [
            'id' => $id,
            'status' => 'booked',
        ]);
    }

    #[Test]
    public function patient_only_sees_own_appointments(): void
    {
        $this->actingAsPatient();
        $this->book('08:00:00')->assertCreated();

        $this->actingAsPatient();
        $this->book('09:00:00')->assertCreated();

        $this->getJson('/api/v1/patient/appointments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slot_start', self::MONDAY.' 09:00:00');
    }

    #[Test]
    public function user_without_patient_profile_gets_403(): void
    {
        Sanctum::actingAs(
            User::factory()->create(['role' => 'patient'])
        );

        $this->book('08:00:00')->assertForbidden();
    }
}
