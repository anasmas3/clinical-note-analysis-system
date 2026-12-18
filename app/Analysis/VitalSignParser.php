<?php

namespace App\Analysis;

/**
 * SDD 5.2: finds vital signs with one regex per vital, e.g. BP\s*(\d{2,3})/(\d{2,3}),
 * and marks them abnormal using the thresholds in system_settings (SDD 5.3).
 */
class VitalSignParser
{
    /** @return list<array<string, mixed>>  rows for vital_signs */
    public function parse(string $text): array
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
