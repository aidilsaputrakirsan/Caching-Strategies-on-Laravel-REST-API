<?php

namespace App\Repositories;

use App\Models\Patient;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Appointment;
use App\Support\CacheManagerService;
use Illuminate\Support\Facades\DB;

/**
 * Read-through cached repository for the SIM-RS REST API.
 *
 * Every read goes through CacheManagerService::remember() with an EXPLICIT
 * key + TTL, so all four cache drivers are compared on an identical code path.
 * Writes invalidate the precise keys they affect (cache invalidation scenario).
 */
class HealthcareRepository
{
    public function __construct(private CacheManagerService $cache) {}

    /** GET /api/patients/{id} — patient + latest 10 medical records. */
    public function getPatientWithRecentRecords(int $id): ?array
    {
        $ttl = (int) env('CACHE_TTL_PATIENT', 300);

        return $this->cache->remember(
            CacheManagerService::patientKey($id),
            $ttl,
            function () use ($id) {
                $patient = Patient::find($id);
                if (! $patient) return null;

                $records = MedicalRecord::where('patient_id', $id)
                    ->orderByDesc('visit_date')
                    ->limit(10)
                    ->get(['id', 'doctor_id', 'visit_date', 'diagnosis_icd10', 'prescription_summary', 'vital_signs_json']);

                return [
                    'patient' => [
                        'id' => $patient->id,
                        'mrn' => $patient->mrn,
                        'gender' => $patient->gender,
                        'blood_type' => $patient->blood_type,
                        'chronic_flag' => $patient->chronic_flag,
                        'vip_flag' => $patient->vip_flag,
                    ],
                    'recent_records' => $records,
                ];
            }
        );
    }

    /** GET /api/patients/{id}/history?limit=N — filtered visit history. */
    public function getPatientHistory(int $id, int $limit): ?array
    {
        $limit = max(1, min($limit, 100));
        $ttl = (int) env('CACHE_TTL_HISTORY', 300);

        return $this->cache->remember(
            CacheManagerService::patientHistoryKey($id, $limit),
            $ttl,
            function () use ($id, $limit) {
                if (! Patient::whereKey($id)->exists()) return null;

                $records = MedicalRecord::where('patient_id', $id)
                    ->orderByDesc('visit_date')
                    ->limit($limit)
                    ->get(['id', 'doctor_id', 'visit_date', 'diagnosis_icd10', 'prescription_summary']);

                return [
                    'patient_id' => $id,
                    'limit' => $limit,
                    'count' => $records->count(),
                    'history' => $records,
                ];
            }
        );
    }

    /** GET /api/doctors/{id}/schedule — appointments for the next 7 days. */
    public function getDoctorSchedule(int $id): ?array
    {
        $ttl = (int) env('CACHE_TTL_SCHEDULE', 300);

        return $this->cache->remember(
            CacheManagerService::doctorScheduleKey($id),
            $ttl,
            function () use ($id) {
                $doctor = Doctor::find($id);
                if (! $doctor) return null;

                $appts = Appointment::where('doctor_id', $id)
                    ->whereBetween('slot_datetime', [now(), now()->addDays(7)])
                    ->orderBy('slot_datetime')
                    ->get(['id', 'patient_id', 'slot_datetime', 'status']);

                return [
                    'doctor' => [
                        'id' => $doctor->id,
                        'npa' => $doctor->npa,
                        'specialty' => $doctor->specialty,
                        'weekly_template' => $doctor->schedule_json,
                    ],
                    'upcoming_7d' => $appts,
                ];
            }
        );
    }

    /** GET /api/queue/today — today's queue with status aggregation. */
    public function getQueueToday(): array
    {
        $ttl = (int) env('CACHE_TTL_QUEUE', 60);

        return $this->cache->remember(
            CacheManagerService::queueTodayKey(),
            $ttl,
            function () {
                $start = now()->startOfDay();
                $end = now()->endOfDay();

                $byStatus = Appointment::whereBetween('slot_datetime', [$start, $end])
                    ->select('status', DB::raw('count(*) as total'))
                    ->groupBy('status')
                    ->pluck('total', 'status');

                $waiting = Appointment::whereBetween('slot_datetime', [$start, $end])
                    ->whereIn('status', ['scheduled', 'waiting'])
                    ->orderBy('slot_datetime')
                    ->limit(50)
                    ->get(['id', 'patient_id', 'doctor_id', 'slot_datetime', 'status']);

                return [
                    'date' => now()->format('Y-m-d'),
                    'summary' => $byStatus,
                    'next_waiting' => $waiting,
                ];
            }
        );
    }

    /** POST /api/medical_records — create a record and invalidate affected caches. */
    public function createMedicalRecord(array $data): MedicalRecord
    {
        $record = MedicalRecord::create([
            'patient_id' => $data['patient_id'],
            'doctor_id' => $data['doctor_id'],
            'visit_date' => $data['visit_date'] ?? now()->format('Y-m-d'),
            'diagnosis_icd10' => $data['diagnosis_icd10'],
            'prescription_summary' => $data['prescription_summary'],
            'vital_signs_json' => $data['vital_signs_json'] ?? [],
            'created_at' => now(),
        ]);

        $this->invalidatePatientCaches((int) $data['patient_id']);

        return $record;
    }

    /** Invalidate the precise keys affected by a new record for a patient. */
    public function invalidatePatientCaches(int $patientId): void
    {
        $this->cache->forget(CacheManagerService::patientKey($patientId));
        // History keys are parameterised by limit; forget the common ones.
        foreach ([5, 10, 20, 50, 100] as $limit) {
            $this->cache->forget(CacheManagerService::patientHistoryKey($patientId, $limit));
        }
    }
}
