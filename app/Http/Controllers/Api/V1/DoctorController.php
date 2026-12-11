<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DoctorSlotsRequest;
use App\Http\Requests\ListDoctorsRequest;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use App\Services\SlotService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DoctorController extends Controller
{
    public function __construct(
        private readonly SlotService $slotService
    ) {}

    public function index(ListDoctorsRequest $request): AnonymousResourceCollection
    {
        $doctors = Doctor::query()
            ->active()
            ->with(['user:id,name', 'specialization:id,name'])
            ->when(
                $request->validated('specialization_id'),
                fn (Builder $query, $id) => $query->where('specialization_id', $id),
            )
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return DoctorResource::collection($doctors);
    }

    public function slots(
        DoctorSlotsRequest $request,
        Doctor $doctor
    ): JsonResponse {
        abort_unless($doctor->is_active, 404);

        $date = CarbonImmutable::createFromFormat(
            'Y-m-d',
            $request->validated('date')
        )->startOfDay();

        return response()->json([
            'data' => [
                'doctor_id' => $doctor->id,
                'date' => $date->toDateString(),
                'slots' => $this->slotService->availableSlots($doctor, $date),
            ],
        ]);
    }
}
