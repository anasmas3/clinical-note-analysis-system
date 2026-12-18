<?php

use App\Http\Controllers\Api\FhirController;
use App\Services\FhirMapper;
use Illuminate\Support\Facades\Route;

/*
 * The simulated FHIR R4 API (SDD 7.5, FR-40). Every call needs the X-API-Key header;
 * the ApiKey middleware checks it and writes the call to the audit log.
 */
Route::middleware(['api.key', 'throttle:60,1'])->prefix('fhir')->group(function () {
    Route::get('/Patient/{mrn}', [FhirController::class, 'patient'])->name('fhir.patient');
    Route::get('/{type}', [FhirController::class, 'search'])->whereIn('type', FhirMapper::SEARCH_TYPES)->name('fhir.search');
    Route::post('/Bundle', [FhirController::class, 'import'])->name('fhir.import');
});
