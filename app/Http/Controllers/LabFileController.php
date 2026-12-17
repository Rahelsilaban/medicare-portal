<?php

namespace App\Http\Controllers;

use App\Models\LabResult;
use App\Services\LabResultService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LabFileController extends Controller
{
    public function __invoke(int $labResult): StreamedResponse
    {
        $record = LabResult::findOrFail($labResult);

        $disk = Storage::disk(LabResultService::DISK);

        abort_unless(
            $disk->exists($record->file_path),
            404,
            'File tidak ditemukan.'
        );

        $actual = hash_file(
            'sha256',
            $disk->path($record->file_path)
        );

        if (! hash_equals($record->sha256, $actual)) {
            Log::critical('Integritas file hasil lab gagal', [
                'lab_result_id' => $record->id,
            ]);

            abort(500, 'File hasil lab gagal diverifikasi.');
        }

        // TODO M5: catat audit log "download"
        return $disk->download(
            $record->file_path,
            Str::slug($record->title).'.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
