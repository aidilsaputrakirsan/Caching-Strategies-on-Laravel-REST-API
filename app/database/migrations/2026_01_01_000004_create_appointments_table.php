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
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('doctor_id');
            $table->dateTime('slot_datetime');
            $table->enum('status', ['scheduled', 'waiting', 'in_progress', 'done', 'cancelled'])
                  ->default('scheduled');
            $table->timestamp('created_at')->nullable();

            // "today's queue" and "doctor's upcoming schedule" lookups.
            $table->index(['slot_datetime', 'status'], 'appt_slot_status_idx');
            $table->index(['doctor_id', 'slot_datetime'], 'appt_doctor_slot_idx');

            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
            $table->foreign('doctor_id')->references('id')->on('doctors')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
