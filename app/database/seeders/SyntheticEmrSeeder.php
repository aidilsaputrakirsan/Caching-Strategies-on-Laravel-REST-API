<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Faker\Factory as FakerFactory;

/**
 * Generates synthetic SIM-RS (Indonesian health information system) data.
 *
 * ALL DATA IS SYNTHETIC. No real patient information is used:
 *   - Names are generated with Faker id_ID and stored only as a SHA-256 token
 *     (name_hash) — the plain name is never persisted.
 *   - MRN (medical record number) is a salted SHA-256 hash.
 * See docs/ETHICS.md.
 *
 * Determinism: Faker and PHP's RNG are seeded from RANDOM_SEED so the dataset
 * is reproducible across runs (required for the benchmark methodology).
 *
 * Scale is controlled by SEED_* env vars (dev-small vs full).
 */
class SyntheticEmrSeeder extends Seeder
{
    public function run(): void
    {
        $seed = (int) env('RANDOM_SEED', 20260615);
        mt_srand($seed);
        $faker = FakerFactory::create('id_ID');
        $faker->seed($seed);

        $nPatients     = (int) env('SEED_PATIENTS', 5000);
        $nDoctors      = (int) env('SEED_DOCTORS', 1000);
        $nRecords      = (int) env('SEED_MEDICAL_RECORDS', 50000);
        $nAppointments = (int) env('SEED_APPOINTMENTS', 2000);
        $hotFraction   = (float) env('SEED_HOT_FRACTION', 0.05);

        $this->command->info("Seeding (deterministic, seed={$seed}):");
        $this->command->info("  patients={$nPatients} doctors={$nDoctors} records={$nRecords} appointments={$nAppointments} hot={$hotFraction}");

        // Speed up bulk insert.
        DB::disableQueryLog();

        $this->seedDoctors($faker, $nDoctors);
        $this->seedPatients($faker, $nPatients, $hotFraction);
        $this->seedMedicalRecords($faker, $nPatients, $nDoctors, $nRecords, $hotFraction);
        $this->seedAppointments($faker, $nPatients, $nDoctors, $nAppointments);

        $this->command->info('Seeding done.');
    }

    private function seedDoctors($faker, int $n): void
    {
        $specialties = ['Umum', 'Anak', 'Penyakit Dalam', 'Bedah', 'Obgyn',
                        'Mata', 'THT', 'Kulit', 'Saraf', 'Jantung', 'Gigi', 'Paru'];
        $days = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

        $batch = [];
        for ($i = 1; $i <= $n; $i++) {
            // Each doctor works a deterministic subset of days with a start hour.
            $schedule = [];
            foreach ($days as $d) {
                if (mt_rand(0, 100) < 70) {                 // ~70% chance working that day
                    $startHour = mt_rand(8, 13);
                    $schedule[$d] = sprintf('%02d:00-%02d:00', $startHour, $startHour + 4);
                }
            }
            $batch[] = [
                'npa' => 'NPA' . str_pad((string) $i, 8, '0', STR_PAD_LEFT),
                'name' => 'dr. ' . $faker->name(),
                'specialty' => $specialties[$i % count($specialties)],
                'schedule_json' => json_encode($schedule),
                'created_at' => now(),
            ];
            if (count($batch) >= 1000) {
                DB::table('doctors')->insert($batch);
                $batch = [];
            }
        }
        if ($batch) DB::table('doctors')->insert($batch);
        $this->command->info("  -> doctors seeded");
    }

    private function seedPatients($faker, int $n, float $hotFraction): void
    {
        $bloodTypes = ['A', 'B', 'AB', 'O'];
        $salt = 'simrs-bench-salt';      // fixed salt -> deterministic but irreversible-ish hash
        $hotCount = (int) floor($n * $hotFraction);

        $batch = [];
        for ($i = 1; $i <= $n; $i++) {
            $isHot = $i <= $hotCount;     // first hotCount patients are the "hot keys"
            $name = $faker->name();
            $batch[] = [
                'mrn' => hash('sha256', $salt . 'mrn' . $i),
                'name_hash' => hash('sha256', $salt . $name),
                'dob' => $faker->dateTimeBetween('-90 years', '-1 years')->format('Y-m-d'),
                'gender' => mt_rand(0, 1) ? 'M' : 'F',
                'blood_type' => $bloodTypes[mt_rand(0, 3)],
                'chronic_flag' => $isHot ? 1 : 0,
                'vip_flag' => ($isHot && mt_rand(0, 1)) ? 1 : 0,
                'created_at' => now(),
            ];
            if (count($batch) >= 2000) {
                DB::table('patients')->insert($batch);
                $batch = [];
            }
        }
        if ($batch) DB::table('patients')->insert($batch);
        $this->command->info("  -> patients seeded (hot={$hotCount})");
    }

    private function seedMedicalRecords($faker, int $nPatients, int $nDoctors, int $n, float $hotFraction): void
    {
        $icd10 = ['E11.9', 'I10', 'J06.9', 'K29.7', 'A09', 'M54.5',
                  'N39.0', 'J45.909', 'E78.5', 'R51', 'B34.9', 'L23.9'];
        $rx = ['Paracetamol 500mg', 'Amoxicillin 500mg', 'Metformin 850mg',
               'Amlodipine 5mg', 'Omeprazole 20mg', 'Salbutamol inhaler',
               'Cetirizine 10mg', 'Simvastatin 20mg'];
        $hotCount = max(1, (int) floor($nPatients * $hotFraction));

        $batch = [];
        for ($i = 1; $i <= $n; $i++) {
            // 60% of records belong to the hot patients -> mimics Zipfian access skew
            // at the data level too (chronic patients visit more often).
            if (mt_rand(0, 100) < 60) {
                $patientId = mt_rand(1, $hotCount);
            } else {
                $patientId = mt_rand(1, $nPatients);
            }
            $vitals = [
                'systolic' => mt_rand(90, 160),
                'diastolic' => mt_rand(60, 100),
                'hr' => mt_rand(55, 110),
                'temp' => round(mt_rand(360, 390) / 10, 1),
                'spo2' => mt_rand(94, 100),
            ];
            $batch[] = [
                'patient_id' => $patientId,
                'doctor_id' => mt_rand(1, $nDoctors),
                'visit_date' => $faker->dateTimeBetween('-3 years', 'now')->format('Y-m-d'),
                'diagnosis_icd10' => $icd10[mt_rand(0, count($icd10) - 1)],
                'prescription_summary' => $rx[mt_rand(0, count($rx) - 1)],
                'vital_signs_json' => json_encode($vitals),
                'created_at' => now(),
            ];
            if (count($batch) >= 5000) {
                DB::table('medical_records')->insert($batch);
                $batch = [];
            }
        }
        if ($batch) DB::table('medical_records')->insert($batch);
        $this->command->info("  -> medical_records seeded");
    }

    private function seedAppointments($faker, int $nPatients, int $nDoctors, int $n): void
    {
        $statuses = ['scheduled', 'waiting', 'in_progress', 'done', 'cancelled'];

        $batch = [];
        for ($i = 1; $i <= $n; $i++) {
            // Mix of today's slots (for queue endpoint) and future slots (for schedule).
            if (mt_rand(0, 100) < 40) {
                $slot = $faker->dateTimeBetween('today', 'today +12 hours');
                $status = $statuses[mt_rand(0, 3)]; // not cancelled mostly
            } else {
                $slot = $faker->dateTimeBetween('now', '+7 days');
                $status = 'scheduled';
            }
            $batch[] = [
                'patient_id' => mt_rand(1, $nPatients),
                'doctor_id' => mt_rand(1, $nDoctors),
                'slot_datetime' => $slot->format('Y-m-d H:i:s'),
                'status' => $status,
                'created_at' => now(),
            ];
            if (count($batch) >= 2000) {
                DB::table('appointments')->insert($batch);
                $batch = [];
            }
        }
        if ($batch) DB::table('appointments')->insert($batch);
        $this->command->info("  -> appointments seeded");
    }
}
