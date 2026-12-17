<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLabResultRequest;
use App\Http\Resources\LabResultResource;
use App\Models\MedicalRecord;
use App\Services\LabResultService;
use Illuminate\Http\JsonResponse;

class AdminLabResultController extends Controller
{
    public function __construct(private readonly LabResultService $labResultService) {}

    public function store(StoreLabResultRequest $request): JsonResponse
    {
        $record = MedicalRecord::query()->findOrFail($request->validated('medical_record_id'));

        $labResult = $this->labResultService->store(
            $record,
            $request->file('file'),
            $request->validated('title'),
            $request->user(),
        );

        return LabResultResource::make($labResult)->response()->setStatusCode(201);
    }
}
