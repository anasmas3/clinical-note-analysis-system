<?php

namespace App\Analysis;

/**
 * SDD 5.2, FR-27: builds the note's summary from a template: main complaint
 * (first symptom in the history), positive findings, diagnoses, medications
 * with doses, abnormal vital signs and plan items. Negated findings, a
 * relative's conditions and allergies are left out. Empty lines are skipped.
 */
class SummaryGenerator
{
    private const VITAL_NAMES = ['bp' => 'BP', 'hr' => 'HR', 'temp' => 'Temp', 'spo2' => 'SpO2', 'rr' => 'RR', 'glucose' => 'Glucose'];

    /**
     * @param  list<array<string, mixed>>  $entities
     * @param  list<array<string, mixed>>  $vitals
     * @param  list<array<string, mixed>>  $sections
     */
    public function generate(array $entities, array $vitals, array $sections): string
    {
        $own = array_values(array_filter($entities, fn ($e) => empty($e['is_negated']) && empty($e['context'])));
        $symptoms = array_filter($own, fn ($e) => $e['term_category'] === 'symptom');

        $historySymptoms = array_filter($symptoms, fn ($e) => $e['section'] === 'history');
        $complaint = (reset($historySymptoms) ?: reset($symptoms)) ?: null;

        $diagnoses = $this->names(array_filter($own, fn ($e) => $e['term_category'] === 'diagnosis'), withCode: true);
        $medications = $this->medications(array_filter($own, fn ($e) => $e['term_category'] === 'medication'));
        $plan = $this->names(array_filter($own, fn ($e) => $e['category'] === 'treatment_plan'));
        $abnormal = array_map(
            fn ($v) => self::VITAL_NAMES[$v['type']].' '.$v['value'].($v['type'] === 'spo2' ? '%' : ' '.$v['unit']),
            array_filter($vitals, fn ($v) => $v['is_abnormal'])
        );

        $lines = [
            'Main complaint' => $complaint ? [$complaint['term']] : [],
            'Positive findings' => $this->names($symptoms),
            'Diagnoses' => $diagnoses,
            'Medications' => $medications,
            'Abnormal vital signs' => array_values(array_unique($abnormal)),
            'Plan' => $plan,
        ];

        $summary = [];
        foreach ($lines as $label => $items) {
            if ($items !== []) {
                $summary[] = $label.': '.implode(', ', $items).'.';
            }
        }

        return $summary === [] ? 'No findings were recognised in this note.' : implode("\n", $summary);
    }

    /** Unique term names, in the order they appear. */
    private function names(array $entities, bool $withCode = false): array
    {
        $names = [];
        foreach ($entities as $entity) {
            $names[$entity['term']] ??= $withCode && ! empty($entity['icd10'])
                ? $entity['term'].' ('.$entity['icd10'].')'
                : $entity['term'];
        }

        return array_values($names);
    }

    /** "amlodipine 5 mg daily": the first mention that has a dose wins. */
    private function medications(array $entities): array
    {
        $medications = [];
        foreach ($entities as $entity) {
            $detail = trim(implode(' ', array_filter([
                isset($entity['value']) ? $entity['value'].' '.($entity['unit'] ?? '') : null,
                $entity['frequency'] ?? null,
            ])));
            if (! isset($medications[$entity['term']]) || ($detail !== '' && $medications[$entity['term']] === $entity['term'])) {
                $medications[$entity['term']] = trim($entity['term'].' '.$detail);
            }
        }

        return array_values($medications);
    }
}
