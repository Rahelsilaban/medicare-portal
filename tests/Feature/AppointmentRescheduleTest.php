<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AppointmentRescheduleTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-12-14';

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::MONDAY . ' 07:00:00'));

        $this->doctor = Doctor::factory()->create();

        // Jadwal Senin 08:00-12:00, durasi setiap slot 30 menit.
        DoctorSchedule::factory()->create([
            'doctor_id' => $this->doctor->id,
        ]);
    }

    private function actingAsPatient(): Patient
    {
        $user = User::factory()->create([
            'role' => 'patient',
        ]);

        $patient = Patient::factory()->for($user)->create();

        Sanctum::actingAs($user);

        return $patient;
    }

    private function book(string $time): int
    {
        return $this->postJson('/api/v1/patient/appointments', [
            'doctor_id' => $this->doctor->id,
            'slot_start' => self::MONDAY . ' ' . $time,
        ])
            ->assertCreated()
            ->json('data.id');
    }

    private function reschedule(int $id, string $slotStart): TestResponse
    {
        return $this->patchJson(
            "/api/v1/patient/appointments/{$id}/reschedule",
            [
                'slot_start' => $slotStart,
            ]
        );
    }

    private function cancel(int $id): TestResponse
    {
        return $this->patchJson(
            "/api/v1/patient/appointments/{$id}/cancel"
        );
    }

    #[Test]
    public function cancel_less_than_2_hours_before_is_rejected(): void
    {
        $this->actingAsPatient();

        $id = $this->book('08:00:00');

        $this->cancel($id)
            ->assertForbidden()
            ->assertJsonPath(
                'message',
                'Janji hanya bisa dibatalkan paling lambat 2 jam sebelum jadwal.'
            );

        $this->assertDatabaseHas('appointments', [
            'id' => $id,
            'status' => 'booked',
        ]);
    }

    #[Test]
    public function cancel_exactly_2_hours_before_is_allowed(): void
    {
        $this->actingAsPatient();

        $id = $this->book('09:00:00');

        $this->cancel($id)
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    #[Test]
    public function patient_can_reschedule_to_another_free_slot(): void
    {
        $this->actingAsPatient();

        $id = $this->book('10:00:00');

        $this->reschedule($id, self::MONDAY . ' 11:00:00')
            ->assertOk()
            ->assertJsonPath('data.status', 'booked')
            ->assertJsonPath(
                'data.slot_start',
                self::MONDAY . ' 11:00:00'
            )
            ->assertJsonPath(
                'data.slot_end',
                self::MONDAY . ' 11:30:00'
            );

        $this->assertDatabaseHas('appointments', [
            'id' => $id,
            'slot_lock' => self::MONDAY . ' 11:00:00',
            'appointment_date' => self::MONDAY . ' 00:00:00',
        ]);

        $this->assertDatabaseCount('appointments', 1);

        // Slot lama terbuka kembali, sedangkan slot baru terkunci.
        $this->getJson(
            "/api/v1/doctors/{$this->doctor->id}/slots?date=" . self::MONDAY
        )
            ->assertOk()
            ->assertJsonCount(7, 'data.slots')
            ->assertJsonFragment(['start' => '10:00'])
            ->assertJsonMissing(['start' => '11:00']);
    }

    #[Test]
    public function reschedule_to_taken_slot_returns_409_and_keeps_old_slot(): void
    {
        $this->actingAsPatient();

        $this->book('11:00:00');

        $this->actingAsPatient();

        $id = $this->book('10:00:00');

        $this->reschedule($id, self::MONDAY . ' 11:00:00')
            ->assertStatus(409);

        $this->assertDatabaseHas('appointments', [
            'id' => $id,
            'slot_lock' => self::MONDAY . ' 10:00:00',
            'status' => 'booked',
        ]);
    }

    #[Test]
    public function reschedule_to_slot_outside_schedule_returns_409(): void
    {
        $this->actingAsPatient();

        $id = $this->book('10:00:00');

        // Jam tidak sesuai interval jadwal.
        $this->reschedule($id, self::MONDAY . ' 10:10:00')
            ->assertStatus(409);

        // Hari Selasa tidak memiliki jadwal dokter.
        $this->reschedule($id, '2026-12-15 10:00:00')
            ->assertStatus(409);
    }

    #[Test]
    public function reschedule_to_past_slot_returns_422(): void
    {
        $this->actingAsPatient();

        $id = $this->book('10:00:00');

        $this->reschedule($id, self::MONDAY . ' 06:00:00')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slot_start');
    }

    #[Test]
    public function reschedule_less_than_2_hours_before_is_rejected(): void
    {
        $this->actingAsPatient();

        $id = $this->book('08:00:00');

        $this->reschedule($id, self::MONDAY . ' 11:00:00')
            ->assertForbidden()
            ->assertJsonPath(
                'message',
                'Janji hanya bisa dijadwal ulang paling lambat 2 jam sebelum jadwal.'
            );
    }

    #[Test]
    public function cancelled_appointment_cannot_be_rescheduled(): void
    {
        $this->actingAsPatient();

        $id = $this->book('10:00:00');

        $this->cancel($id)->assertOk();

        $this->reschedule($id, self::MONDAY . ' 11:00:00')
            ->assertForbidden();
    }

    #[Test]
    public function other_patient_cannot_reschedule(): void
    {
        $this->actingAsPatient();

        $id = $this->book('10:00:00');

        // Login sebagai pasien berbeda.
        $this->actingAsPatient();

        $this->reschedule($id, self::MONDAY . ' 11:00:00')
            ->assertNotFound();

        // Jadwal lama harus tetap tersimpan.
        $this->assertDatabaseHas('appointments', [
            'id' => $id,
            'slot_lock' => self::MONDAY . ' 10:00:00',
        ]);
    }
}
