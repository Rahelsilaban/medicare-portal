<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete(); // salinan untuk Policy
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->text('diagnosis'); // terenkripsi
            $table->string('icd10_code', 10)->nullable();
            $table->text('notes')->nullable(); // terenkripsi
            $table->timestamps();

            $table->index(['patient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};
