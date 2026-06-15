# Fase 2 — Verification Evidence (real output)

Captured 2026-06-15, **dev scale** (`SEED_PATIENTS=5000`), driver = redis.
All output below is real (not mocked), reproduced from the running stack.

## Seeded record counts (authoritative COUNT)

```json
{
  "patients": 5000,
  "doctors": 1000,
  "medical_records": 50000,
  "appointments": 2000,
  "hot_patients": 250,
  "vip_patients": 125
}
```

Hot fraction = 250/5000 = 5% (matches `SEED_HOT_FRACTION=0.05`). Deterministic seed = 20260615.

## Database size (MySQL information_schema)

| table | data_mb | idx_mb | rows (approx) |
|-------|--------:|-------:|--------------:|
| medical_records | 8.52 | 5.03 | ~49638 |
| patients | 1.52 | 2.16 | ~4830 |
| doctors | 0.20 | 0.11 | 1000 |
| appointments | 0.14 | 0.23 | 2000 |
| **TOTAL** | | | **18.05 MB** |

(row counts are MySQL estimates; exact counts above.)

## Tests

`php artisan test --testsuite=Feature` → **7 passed (49 assertions)**.

## Endpoint samples (abridged — full JSON captured in chat log)

- `GET /api/patients/1` → patient + latest 10 records, `meta.cache_driver=redis`.
- `GET /api/doctors/1/schedule` → doctor + upcoming 7-day appointments.
- `GET /api/queue/today` → status summary `{in_progress, scheduled, done, waiting}` + next_waiting list.
- `GET /api/patients/1/history?limit=3` → 3 history rows.
- `POST /api/medical_records` → `{created:{id:50001,...}, invalidated_patient_id:1}`.

## Cache invalidation — empirical proof

After POSTing a new record (id=50001, "Insulin glargine") for patient 1, the
very next `GET /api/patients/1` returned that record at the top of
`recent_records`, confirming the write invalidated the stale cached entry.

## Redis state

Redis v7.4.9. After exercising the endpoints, DB 1 held exactly the expected keys:

```
simrs-cache-benchmark-...-cache-patient:1:detail
simrs-cache-benchmark-...-cache-patient:1:history:3
simrs-cache-benchmark-...-cache-doctor:1:schedule7d
simrs-cache-benchmark-...-cache-queue:today:2026-06-15
```

## Known notes (not blockers)

- `/up` health route returns 500 due to a view-cache write permission quirk
  under the mounted volume; the **API endpoints are unaffected**. Will pin a
  writable storage path / cache:clear in the benchmark warmup (Fase 4).
- Invalidation forgets history keys for limits [5,10,20,50,100]; the workload
  uses fixed limits within this set, so this is sufficient for the experiment.
