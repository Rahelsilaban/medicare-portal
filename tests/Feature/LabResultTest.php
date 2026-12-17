<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\LabResult;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LabResultTest extends TestCase
{
    use RefreshDatabase;

    private const PDF_CONTENT = '%PDF-1.4 hasil lab dummy';

    private MedicalRecord $record;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        $this->record = MedicalRecord::factory()->create([
            'appointment_id' => Appointment::factory()->create()->id,
        ]);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function pdf(string $name = 'hasil.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, self::PDF_CONTENT);
    }

    private function upload(?UploadedFile $file = null): TestResponse
    {
        return $this->postJson('/api/v1/admin/lab-results', [
            'medical_record_id' => $this->record->id,
            'title' => 'Darah lengkap',
            'file' => $file ?? $this->pdf(),
        ]);
    }

    private function uploadedLab(): LabResult
    {
        Sanctum::actingAs($this->admin);
        $this->upload()->assertCreated();

        return LabResult::query()->firstOrFail();
    }

    private function patientUser(): User
    {
        return $this->record->patient->user;
    }

    private function linkFor(LabResult $lab): string
    {
        return $this->getJson("/api/v1/lab-results/{$lab->id}/download-link")
            ->assertOk()
            ->json('data.url');
    }

    #[Test]
    public function admin_uploads_pdf_to_private_disk_with_random_name(): void
    {
        Sanctum::actingAs($this->admin);

        $this->upload($this->pdf('nama-asli-pasien.pdf'))
            ->assertCreated()
            ->assertJsonPath('data.title', 'Darah lengkap')
            ->assertJsonPath('data.mime', 'application/pdf')
            ->assertJsonMissingPath('data.file_path');

        $lab = LabResult::query()->firstOrFail();

        Storage::disk('local')->assertExists($lab->file_path);
        $this->assertStringStartsWith('lab-results/', $lab->file_path);
        $this->assertStringNotContainsString('nama-asli-pasien', $lab->file_path);
        $this->assertSame(hash('sha256', self::PDF_CONTENT), $lab->sha256);
        $this->assertSame($this->record->patient_id, $lab->patient_id);
        $this->assertSame($this->admin->id, $lab->uploaded_by);
    }

    #[Test]
    public function non_pdf_and_too_large_files_are_rejected(): void
    {
        Sanctum::actingAs($this->admin);

        $this->upload(UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->upload(UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('lab_results', 0);
    }

    #[Test]
    public function only_admin_can_upload(): void
    {
        Sanctum::actingAs($this->patientUser());
        $this->upload()->assertForbidden();

        Sanctum::actingAs($this->record->doctor->user);
        $this->upload()->assertForbidden();

        $this->assertDatabaseCount('lab_results', 0);
    }

    #[Test]
    public function patient_gets_temporary_link_and_downloads_file(): void
    {
        $lab = $this->uploadedLab();
        Sanctum::actingAs($this->patientUser());

        $url = $this->linkFor($lab);
        $this->assertStringStartsWith("/files/lab/{$lab->id}?expires=", $url);

        $this->get($url)
            ->assertOk()
            ->assertDownload('darah-lengkap.pdf');
    }

    #[Test]
    public function link_expires_after_5_minutes(): void
    {
        $lab = $this->uploadedLab();
        Sanctum::actingAs($this->patientUser());
        $url = $this->linkFor($lab);

        $this->travel(6)->minutes();

        $this->get($url)->assertForbidden();
    }

    #[Test]
    public function tampered_signature_is_rejected(): void
    {
        $lab = $this->uploadedLab();
        Sanctum::actingAs($this->patientUser());
        $url = $this->linkFor($lab);

        $this->get($url.'0')->assertForbidden();
        $this->get(str_replace("/files/lab/{$lab->id}?", '/files/lab/999?', $url))->assertForbidden();
    }

    #[Test]
    public function only_owner_author_doctor_or_admin_can_get_link(): void
    {
        $lab = $this->uploadedLab();

        Sanctum::actingAs($this->record->doctor->user);
        $this->getJson("/api/v1/lab-results/{$lab->id}/download-link")->assertOk();

        Sanctum::actingAs($this->admin);
        $this->getJson("/api/v1/lab-results/{$lab->id}/download-link")->assertOk();

        Sanctum::actingAs(Patient::factory()->create()->user);
        $this->getJson("/api/v1/lab-results/{$lab->id}/download-link")->assertNotFound();

        Sanctum::actingAs(Doctor::factory()->create()->user);
        $this->getJson("/api/v1/lab-results/{$lab->id}/download-link")->assertNotFound();
    }

    #[Test]
    public function tampered_file_on_disk_is_not_served(): void
    {
        $lab = $this->uploadedLab();
        Sanctum::actingAs($this->patientUser());
        $url = $this->linkFor($lab);

        Storage::disk('local')->put($lab->file_path, '%PDF-1.4 isi palsu');

        $this->get($url)->assertStatus(500);
    }

    #[Test]
    public function lab_results_appear_in_visit_detail(): void
    {
        $lab = $this->uploadedLab();
        Sanctum::actingAs($this->patientUser());

        $this->getJson("/api/v1/patient/visits/{$this->record->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.lab_results')
            ->assertJsonPath('data.lab_results.0.id', $lab->id)
            ->assertJsonPath('data.lab_results.0.title', 'Darah lengkap')
            ->assertJsonMissingPath('data.lab_results.0.file_path');
    }
}
