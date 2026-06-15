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
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('doctor_id');
            $table->date('visit_date');
            $table->string('diagnosis_icd10', 16);        // e.g. "E11.9"
            $table->text('prescription_summary');
            $table->json('vital_signs_json');             // bp, hr, temp, etc.
            $table->timestamp('created_at')->nullable();

            // Composite index for "latest records of a patient" lookups (the hot path).
            $table->index(['patient_id', 'visit_date'], 'mr_patient_visit_idx');
            $table->index('doctor_id', 'mr_doctor_idx');

            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
            $table->foreign('doctor_id')->references('id')->on('doctors')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};
