<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\ScheduleException;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DoctorSlotTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-12-14';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::MONDAY.' 07:00:00'));
    }

    private function actingAsPatient(): User
    {
        $patient = User::factory()->create(['role' => 'patient']);
        Sanctum::actingAs($patient);

        return $patient;
    }

    private function doctorWithMondaySchedule(int $slotMinutes = 30): Doctor
    {
        $doctor = Doctor::factory()->create();

        DoctorSchedule::factory()->create([
            'doctor_id' => $doctor->id,
            'day_of_week' => 1,
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'slot_minutes' => $slotMinutes,
        ]);

        return $doctor;
    }

    private function slotsUrl(Doctor $doctor, string $date): string
    {
        return "/api/v1/doctors/{$doctor->id}/slots?date={$date}";
    }

    #[Test]
    public function schedule_is_split_into_slots_correctly(): void
    {
        $this->actingAsPatient();
        $doctor = $this->doctorWithMondaySchedule();

        $this->getJson($this->slotsUrl($doctor, self::MONDAY))
            ->assertOk()
            ->assertJsonCount(8, 'data.slots')
            ->assertJsonPath('data.slots.0.start', '08:00')
            ->assertJsonPath('data.slots.0.end', '08:30')
            ->assertJsonPath('data.slots.7.start', '11:30')
            ->assertJsonPath('data.slots.7.end', '12:00');
    }

    #[Test]
    public function slot_minutes_from_schedule_is_used(): void
    {
        $this->actingAsPatient();
        $doctor = $this->doctorWithMondaySchedule(15);

        $this->getJson($this->slotsUrl($doctor, self::MONDAY))
            ->assertOk()
            ->assertJsonCount(16, 'data.slots');
    }

    #[Test]
    public function slots_that_already_started_are_removed(): void
    {
        $this->travelTo(Carbon::parse(self::MONDAY.' 09:10:00'));
        $this->actingAsPatient();
        $doctor = $this->doctorWithMondaySchedule();

        $this->getJson($this->slotsUrl($doctor, self::MONDAY))
            ->assertOk()
            ->assertJsonCount(5, 'data.slots')
            ->assertJsonPath('data.slots.0.start', '09:30');
    }

    #[Test]
    public function day_without_schedule_returns_empty_list(): void
    {
        $this->actingAsPatient();
        $doctor = $this->doctorWithMondaySchedule();

        $this->getJson($this->slotsUrl($doctor, '2026-12-19')) // Sabtu
            ->assertOk()
            ->assertExactJson([
                'data' => ['doctor_id' => $doctor->id, 'date' => '2026-12-19', 'slots' => []],
            ]);
    }

    #[Test]
    public function day_on_leave_returns_empty_list(): void
    {
        $this->actingAsPatient();
        $doctor = $this->doctorWithMondaySchedule();
        ScheduleException::factory()->create(['doctor_id' => $doctor->id, 'date' => self::MONDAY]);

        $this->getJson($this->slotsUrl($doctor, self::MONDAY))
            ->assertOk()
            ->assertJsonCount(0, 'data.slots');
    }

    #[Test]
    public function past_date_returns_422(): void
    {
        $this->actingAsPatient();
        $doctor = $this->doctorWithMondaySchedule();

        $this->getJson($this->slotsUrl($doctor, '2026-12-13'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date');
    }

    #[Test]
    public function date_more_than_30_days_ahead_returns_422(): void
    {
        $this->actingAsPatient();
        $doctor = $this->doctorWithMondaySchedule();

        $this->getJson($this->slotsUrl($doctor, '2027-01-13'))->assertOk();

        $this->getJson($this->slotsUrl($doctor, '2027-01-14'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date');
    }

    #[Test]
    public function unverified_user_gets_403(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'patient']);
        Sanctum::actingAs($user);
        $doctor = $this->doctorWithMondaySchedule();

        $this->getJson($this->slotsUrl($doctor, self::MONDAY))->assertForbidden();
    }

    #[Test]
    public function non_patient_role_gets_403(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'doctor']));
        $doctor = $this->doctorWithMondaySchedule();

        $this->getJson($this->slotsUrl($doctor, self::MONDAY))->assertForbidden();
    }

    #[Test]
    public function doctors_can_be_filtered_by_specialization(): void
    {
        $this->actingAsPatient();
        $anak = Specialization::factory()->create(['name' => 'Anak']);
        $gigi = Specialization::factory()->create(['name' => 'Gigi']);
        Doctor::factory()->create(['specialization_id' => $anak->id]);
        Doctor::factory()->create(['specialization_id' => $gigi->id]);
        Doctor::factory()->inactive()->create(['specialization_id' => $anak->id]);

        $this->getJson('/api/v1/doctors?specialization_id='.$anak->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.specialization.name', 'Anak')
            ->assertJsonMissingPath('data.0.phone')
            ->assertJsonMissingPath('data.0.email');
    }
}
