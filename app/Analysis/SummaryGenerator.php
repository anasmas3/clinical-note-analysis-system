<?php

namespace App\Analysis;

/**
 * SDD 5.2: builds the summary from a template: complaint (first symptom in History),
 * positive findings, diagnoses, medications with doses, abnormal vitals, plan items.
 */
class SummaryGenerator
{
    /**
     * @param  list<array<string, mixed>>  $entities
     * @param  list<array<string, mixed>>  $vitals
     * @param  list<array<string, mixed>>  $sections
     */
    public function generate(array $entities, array $vitals, array $sections): string
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
