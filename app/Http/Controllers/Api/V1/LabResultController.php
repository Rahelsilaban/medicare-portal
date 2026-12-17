<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LabResult;
use App\Services\LabResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class LabResultController extends Controller
{
    public function __construct(private readonly LabResultService $labResultService) {}

    public function link(LabResult $labResult): JsonResponse
    {
        Gate::authorize('view', $labResult);

        return response()->json(['data' => $this->labResultService->temporaryLink($labResult)]);
    }
}
