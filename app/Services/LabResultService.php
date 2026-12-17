<?php

namespace App\Services;

use App\Models\LabResult;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Throwable;

class LabResultService
{
    public const DISK = 'local'; // storage/app/private

    private const DIRECTORY = 'lab-results';

    private const LINK_MINUTES = 5;

    public function store(MedicalRecord $record, UploadedFile $file, string $title, User $uploader): LabResult
    {
        $sha256 = hash_file('sha256', $file->getRealPath());
        $path = Storage::disk(self::DISK)->putFile(self::DIRECTORY, $file); // nama acak

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan file hasil lab.');
        }

        try {
            return LabResult::query()->create([
                'medical_record_id' => $record->id,
                'patient_id' => $record->patient_id,
                'title' => $title,
                'file_path' => $path,
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'sha256' => $sha256,
                'uploaded_by' => $uploader->id,
            ]);
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($path); // kompensasi: jangan tinggalkan file yatim

            throw $e;
        }
    }

    /**
     * @return array{url: string, expires_at: string}
     */
    public function temporaryLink(LabResult $labResult): array
    {
        $expiresAt = now()->addMinutes(self::LINK_MINUTES);

        return [
            'url' => URL::temporarySignedRoute(
                'lab-results.file',
                $expiresAt,
                ['labResult' => $labResult->id],
                absolute: false,
            ),
            'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
        ];
    }
}
