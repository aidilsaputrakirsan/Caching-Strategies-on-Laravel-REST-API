<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HealthcareApiTest extends TestCase
{
    use RefreshDatabase;

    /** Seed a tiny deterministic dataset for the API tests. */
    protected function setUp(): void
    {
        parent::setUp();

        DB::table('doctors')->insert([
            'id' => 1, 'npa' => 'NPA00000001', 'name' => 'dr. Test',
            'specialty' => 'Umum', 'schedule_json' => json_encode(['mon' => '08:00-12:00']),
            'created_at' => now(),
        ]);

        DB::table('patients')->insert([
            'id' => 1, 'mrn' => hash('sha256', 'test-mrn-1'),
            'name_hash' => hash('sha256', 'Test Patient'),
            'dob' => '1980-01-01', 'gender' => 'M', 'blood_type' => 'O',
            'chronic_flag' => true, 'vip_flag' => true, 'created_at' => now(),
        ]);

        DB::table('medical_records')->insert([
            'patient_id' => 1, 'doctor_id' => 1, 'visit_date' => now()->format('Y-m-d'),
            'diagnosis_icd10' => 'I10', 'prescription_summary' => 'Amlodipine 5mg',
            'vital_signs_json' => json_encode(['systolic' => 130, 'diastolic' => 85]),
            'created_at' => now(),
        ]);

        DB::table('appointments')->insert([
            'patient_id' => 1, 'doctor_id' => 1,
            'slot_datetime' => now()->addHours(2)->format('Y-m-d H:i:s'),
            'status' => 'scheduled', 'created_at' => now(),
        ]);
    }

    public function test_patient_endpoint_returns_valid_json(): void
    {
        $this->getJson('/api/patients/1')
            ->assertOk()
            ->assertJsonStructure([
                'meta' => ['cache_driver'],
                'data' => ['patient' => ['id', 'mrn', 'gender', 'blood_type'], 'recent_records'],
            ]);
    }

    public function test_patient_history_endpoint_returns_valid_json(): void
    {
        $this->getJson('/api/patients/1/history?limit=5')
            ->assertOk()
            ->assertJsonStructure([
                'meta' => ['cache_driver'],
                'data' => ['patient_id', 'limit', 'count', 'history'],
            ])
            ->assertJsonPath('data.limit', 5);
    }

    public function test_doctor_schedule_endpoint_returns_valid_json(): void
    {
        $this->getJson('/api/doctors/1/schedule')
            ->assertOk()
            ->assertJsonStructure([
                'meta' => ['cache_driver'],
                'data' => ['doctor' => ['id', 'npa', 'specialty'], 'upcoming_7d'],
            ]);
    }

    public function test_queue_today_endpoint_returns_valid_json(): void
    {
        $this->getJson('/api/queue/today')
            ->assertOk()
            ->assertJsonStructure([
                'meta' => ['cache_driver'],
                'data' => ['date', 'summary', 'next_waiting'],
            ]);
    }

    public function test_store_medical_record_creates_and_invalidates(): void
    {
        // Warm the patient cache first.
        $this->getJson('/api/patients/1')->assertOk();

        $this->postJson('/api/medical_records', [
            'patient_id' => 1,
            'doctor_id' => 1,
            'diagnosis_icd10' => 'E11.9',
            'prescription_summary' => 'Metformin 850mg',
            'vital_signs_json' => ['systolic' => 120, 'diastolic' => 80],
        ])
            ->assertCreated()
            ->assertJsonStructure([
                'meta' => ['cache_driver'],
                'created' => ['id', 'patient_id', 'doctor_id', 'visit_date', 'diagnosis_icd10'],
                'invalidated_patient_id',
            ]);

        $this->assertDatabaseHas('medical_records', [
            'patient_id' => 1, 'diagnosis_icd10' => 'E11.9',
        ]);
    }

    public function test_unknown_patient_returns_404(): void
    {
        $this->getJson('/api/patients/999999')->assertNotFound();
    }
}
