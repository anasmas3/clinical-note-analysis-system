<?php

namespace App\Services;

use App\Models\Patient;

/**
 * SDD 7.5: builds simulated FHIR R4 Bundles from CNAS's own data (FR-40-45).
 * Not connected to any hospital system (NFR-29).
 */
class FhirMapper
{
    /** @return array<string, mixed> a FHIR Bundle */
    public function patient(Patient $patient): array
    {
        throw new \LogicException(__METHOD__.' is built in step 5.');
    }

    /** @return array<string, mixed> a FHIR Bundle */
    public function conditions(Patient $patient): array
    {
        throw new \LogicException(__METHOD__.' is built in step 5.');
    }

    /** @return array<string, mixed> a FHIR Bundle */
    public function medicationStatements(Patient $patient): array
    {
        throw new \LogicException(__METHOD__.' is built in step 5.');
    }

    /** @return array<string, mixed> a FHIR Bundle */
    public function observations(Patient $patient): array
    {
        throw new \LogicException(__METHOD__.' is built in step 5.');
    }
}
