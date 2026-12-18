<?php

namespace App\Analysis;

/**
 * What NoteAnalyzer returns (SDD 5.2): the saved findings of one run.
 */
final class AnalysisResult
{
    /**
     * @param  list<array<string, mixed>>  $entities  rows for extracted_entities
     * @param  list<array<string, mixed>>  $vitals    rows for vital_signs
     * @param  list<array<string, mixed>>  $alerts    rows for alerts
     */
    public function __construct(
        public readonly array $entities = [],
        public readonly array $vitals = [],
        public readonly array $alerts = [],
        public readonly string $summary = '',
        public readonly int $analysisMs = 0,
    ) {}
}
