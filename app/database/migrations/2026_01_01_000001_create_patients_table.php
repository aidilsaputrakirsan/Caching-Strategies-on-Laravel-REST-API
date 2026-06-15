<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('mrn', 64)->unique();        // hashed medical record number (no real PII)
            $table->string('name_hash', 64)->index();   // hashed name token
            $table->date('dob');
            $table->enum('gender', ['M', 'F']);
            $table->enum('blood_type', ['A', 'B', 'AB', 'O']);
            $table->boolean('chronic_flag')->default(false);
            $table->boolean('vip_flag')->default(false);
            $table->timestamp('created_at')->nullable();

            // Hot-key patients (VIP/chronic) are queried far more often (Zipfian).
            $table->index(['vip_flag', 'chronic_flag'], 'patients_hot_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
