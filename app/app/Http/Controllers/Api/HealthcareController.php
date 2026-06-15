<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\HealthcareRepository;
use App\Support\CacheManagerService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class HealthcareController extends Controller
{
    public function __construct(
        private HealthcareRepository $repo,
        private CacheManagerService $cache,
    ) {}

    /** GET /api/patients/{id} */
    public function patient(int $id): JsonResponse
    {
        $data = $this->repo->getPatientWithRecentRecords($id);
        if ($data === null) {
            return response()->json(['error' => 'patient not found'], 404);
        }
        return response()->json($this->wrap($data));
    }

    /** GET /api/patients/{id}/history?limit=N */
    public function patientHistory(Request $request, int $id): JsonResponse
    {
        $limit = (int) $request->query('limit', 10);
        $data = $this->repo->getPatientHistory($id, $limit);
        if ($data === null) {
            return response()->json(['error' => 'patient not found'], 404);
        }
        return response()->json($this->wrap($data));
    }

    /** GET /api/doctors/{id}/schedule */
    public function doctorSchedule(int $id): JsonResponse
    {
        $data = $this->repo->getDoctorSchedule($id);
        if ($data === null) {
            return response()->json(['error' => 'doctor not found'], 404);
        }
        return response()->json($this->wrap($data));
    }

    /** GET /api/queue/today */
    public function queueToday(): JsonResponse
    {
        $data = $this->repo->getQueueToday();
        return response()->json($this->wrap($data));
    }

    /** POST /api/medical_records */
    public function storeMedicalRecord(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'patient_id' => 'required|integer|exists:patients,id',
            'doctor_id' => 'required|integer|exists:doctors,id',
            'visit_date' => 'nullable|date',
            'diagnosis_icd10' => 'required|string|max:16',
            'prescription_summary' => 'required|string',
            'vital_signs_json' => 'nullable|array',
        ]);

        $record = $this->repo->createMedicalRecord($validated);

        return response()->json([
            'meta' => ['cache_driver' => $this->cache->driverName()],
            'created' => [
                'id' => $record->id,
                'patient_id' => $record->patient_id,
                'doctor_id' => $record->doctor_id,
                'visit_date' => $record->visit_date->format('Y-m-d'),
                'diagnosis_icd10' => $record->diagnosis_icd10,
            ],
            'invalidated_patient_id' => $record->patient_id,
        ], 201);
    }

    /** Attach a small meta block (which driver served this) to every read. */
    private function wrap(array $payload): array
    {
        return [
            'meta' => ['cache_driver' => $this->cache->driverName()],
            'data' => $payload,
        ];
    }
}
