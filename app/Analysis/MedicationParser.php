<?php

namespace App\Analysis;

/**
 * SDD 5.2: reads dose, unit and frequency after a drug name:
 * (\d+(\.\d+)?)\s*(mg|g|mcg|ml|units?) and daily, bid, tid, qid, prn.
 */
class MedicationParser
{
    /**
     * @param  list<array<string, mixed>>  $medications  medication entities
     * @return list<array<string, mixed>>  the same entities with value, unit and frequency filled in
     */
    public function parse(string $text, array $medications): array
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
