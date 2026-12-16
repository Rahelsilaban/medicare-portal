<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->dateTime('slot_start');
            $table->dateTime('slot_end');
            $table->dateTime('slot_lock')->nullable(); // = slot_start saat aktif, NULL saat batal
            $table->date('appointment_date');
            $table->enum('status', ['booked', 'checked_in', 'in_progress', 'done', 'cancelled', 'no_show'])
                ->default('booked');
            $table->unsignedSmallInteger('queue_number')->nullable(); // diisi saat check-in (M5)
            $table->text('complaint')->nullable(); // terenkripsi
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['doctor_id', 'slot_lock']);
            $table->unique(['doctor_id', 'appointment_date', 'queue_number']);
            $table->index(['patient_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
