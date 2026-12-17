<?php

namespace App\Http\Resources;

use App\Models\LabResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LabResult
 */
class LabResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medical_record_id' => $this->medical_record_id,
            'title' => $this->title,
            'mime' => $this->mime,
            'size' => $this->size,
            'uploaded_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
