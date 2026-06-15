<?php

use App\Http\Controllers\Api\HealthcareController;
use Illuminate\Support\Facades\Route;

/*
 * SIM-RS REST API — read-heavy healthcare endpoints used by the caching
 * benchmark. Routes are intentionally public (no auth middleware) so that
 * authentication overhead does not confound the cache latency measurements;
 * this is a deliberate methodology choice documented in docs/METHODOLOGY.md.
 */

Route::get('/patients/{id}', [HealthcareController::class, 'patient'])
    ->whereNumber('id');

Route::get('/patients/{id}/history', [HealthcareController::class, 'patientHistory'])
    ->whereNumber('id');

Route::get('/doctors/{id}/schedule', [HealthcareController::class, 'doctorSchedule'])
    ->whereNumber('id');

Route::get('/queue/today', [HealthcareController::class, 'queueToday']);

Route::post('/medical_records', [HealthcareController::class, 'storeMedicalRecord']);
