<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use App\Support\BlindIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PatientProfileTest extends TestCase
{
    use RefreshDatabase;

    private const NIK = '3201010101900001';

    private function patientUser(array $patient = [], array $user = []): User
    {
        $u = User::factory()->create(array_merge(['phone' => '081234567890'], $user));
        Patient::factory()->for($u)->create(array_merge(['nik' => self::NIK], $patient));

        return $u;
    }

    #[Test]
    public function registration_creates_patient_record_with_rm_number(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Pasien Dummy',
            'email' => 'pasien@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSuccessful();

        $patient = User::where('email', 'pasien@example.test')->firstOrFail()->patient;

        $this->assertNotNull($patient);
        $this->assertMatchesRegularExpression('/^RM-\d{6}$/', $patient->medical_record_no);
    }

    #[Test]
    public function patient_sees_own_profile_with_masked_identifiers(): void
    {
        Sanctum::actingAs($this->patientUser());

        $response = $this->getJson('/api/v1/patient/profile')
            ->assertOk()
            ->assertJsonPath('data.nik', '3201********0001')
            ->assertJsonPath('data.phone', '0812****7890')
            ->assertJsonMissingPath('data.nik_hash');

        $this->assertStringNotContainsString(self::NIK, $response->getContent());
        $this->assertStringNotContainsString('081234567890', $response->getContent());
    }

    #[Test]
    public function nik_and_address_are_encrypted_and_nik_is_blind_indexed(): void
    {
        $user = $this->patientUser();

        $row = DB::table('patients')->where('user_id', $user->id)->first();

        $this->assertNotSame(self::NIK, $row->nik);
        $this->assertStringStartsWith('eyJpdiI6', $row->nik);
        $this->assertStringStartsWith('eyJpdiI6', $row->address);
        $this->assertSame(BlindIndex::nik(self::NIK), $row->nik_hash);
    }

    #[Test]
    public function patient_can_update_profile(): void
    {
        Sanctum::actingAs($user = $this->patientUser());

        $this->putJson('/api/v1/patient/profile', [
            'nik' => '3201010101900002',
            'address' => 'Jl. Contoh No. 1, Bandung',
            'phone' => '089876543210',
            'gender' => 'female',
            'birth_date' => '1990-01-01',
        ])->assertOk()->assertJsonPath('data.nik', '3201********0002');

        $patient = $user->patient()->first();

        $this->assertSame('3201010101900002', $patient->nik);
        $this->assertSame(BlindIndex::nik('3201010101900002'), $patient->nik_hash);
        $this->assertSame('089876543210', $user->fresh()->phone);
    }

    #[Test]
    public function duplicate_nik_is_rejected(): void
    {
        $this->patientUser();
        Sanctum::actingAs($this->patientUser(['nik' => '3201010101900009']));

        $this->putJson('/api/v1/patient/profile', ['nik' => self::NIK])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nik');
    }

    #[Test]
    public function invalid_nik_format_is_rejected(): void
    {
        Sanctum::actingAs($this->patientUser());

        $this->putJson('/api/v1/patient/profile', ['nik' => '123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nik');
    }

    #[Test]
    public function doctor_cannot_open_patient_profile(): void
    {
        Sanctum::actingAs(User::factory()->doctor()->create());

        $this->getJson('/api/v1/patient/profile')->assertForbidden();
    }

    #[Test]
    public function unverified_patient_cannot_open_profile(): void
    {
        Sanctum::actingAs($this->patientUser([], ['email_verified_at' => null]));

        $this->getJson('/api/v1/patient/profile')->assertForbidden();
    }
}
