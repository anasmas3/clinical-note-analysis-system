<?php

namespace App\Analysis;

use App\Models\Patient;

/**
 * SDD 5.3: turns findings into alerts. Negated entities never raise alerts.
 */
class AlertEngine
{
    /**
     * @param  list<array<string, mixed>>  $entities
     * @param  list<array<string, mixed>>  $vitals
     * @return list<array<string, mixed>>  rows for alerts
     */
    public function evaluate(Patient $patient, array $entities, array $vitals): array
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
