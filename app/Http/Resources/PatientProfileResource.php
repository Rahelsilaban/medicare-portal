<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medical_record_no' => $this->medical_record_no,
            'name' => $this->user?->name,
            'email' => $this->user?->email,

            // NIK ditampilkan dalam bentuk tersamarkan.
            'nik' => $this->nik
                ? substr($this->nik, 0, 4)
                    . str_repeat('*', 8)
                    . substr($this->nik, -4)
                : null,

            // Phone juga ditampilkan secara tersamarkan.
            'phone' => $this->user?->phone
                ? substr($this->user->phone, 0, 4)
                    . '****'
                    . substr($this->user->phone, -4)
                : null,

            'birth_date' => $this->birth_date,
            'gender' => $this->gender,
            'address' => $this->address,
            'blood_type' => $this->blood_type,
        ];
    }
}
