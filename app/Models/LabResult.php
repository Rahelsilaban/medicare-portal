<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabResult extends Model
{
    protected $fillable = [
        'medical_record_id',
        'patient_id',
        'title',
        'file_path',
        'mime',
        'size',
        'sha256',
        'uploaded_by',
    ];

    protected $hidden = ['file_path']; // path internal tidak pernah dikirim ke client

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
