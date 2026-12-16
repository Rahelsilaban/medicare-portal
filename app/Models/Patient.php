<?php

namespace App\Models;

use App\Support\BlindIndex;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = [
        'nik',
        'birth_date',
        'gender',
        'address',
        'blood_type',
    ];

    // Mencegah kebocoran data sensitif melalui toArray()/toJson()
    protected $hidden = [
        'nik',
        'nik_hash',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'address' => 'encrypted',
            'birth_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Patient $patient) {
            if ($patient->isDirty('nik')) {
                $patient->nik_hash = filled($patient->nik)
                    ? BlindIndex::nik($patient->nik)
                    : null;
            }
        });

        static::created(function (Patient $patient) {
            $patient->medical_record_no = sprintf(
                'RM-%06d',
                $patient->id
            );

            $patient->saveQuietly();
        });
    }

    // Relasi ke User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke Appointment
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }
}
