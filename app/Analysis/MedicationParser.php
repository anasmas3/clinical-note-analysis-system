<?php

namespace App\Analysis;

/**
 * SDD 5.2, FR-23: reads the dose, unit and frequency written after a drug
 * name: "amlodipine 5mg daily", "Metformin 1000 mg PO twice daily".
 * It looks from the end of the drug name to the end of the line, the next
 * sentence or the next drug, whichever comes first.
 */
class MedicationParser
{
    /** How far after the drug name to look, in characters. */
    private const WINDOW = 60;

    private const DOSE = '/^[\s:,-]*(\d+(?:\.\d+)?)\s*(mg|g|mcg|ml|mL|units?|iu|IU)\b/i';

    /** Longer phrases first, so "twice daily" is found before "daily". */
    private const FREQUENCIES = [
        'once daily', 'twice daily', 'three times daily', 'four times daily', 'every other day',
        'at bedtime', 'as needed', 'daily', 'nightly', 'weekly', 'bid', 'tid', 'qid', 'qhs', 'prn', 'od', 'stat',
    ];

    /**
     * @param  list<array<string, mixed>>  $medications  medication entities
     * @return list<array<string, mixed>>  the same entities with value, unit and frequency filled in
     */
    public function parse(string $text, array $medications): array
    {
        usort($medications, fn ($a, $b) => $a['start_pos'] <=> $b['start_pos']);

        foreach ($medications as $i => $medication) {
            $from = $medication['end_pos'];
            $limit = min(strlen($text), $from + self::WINDOW, $medications[$i + 1]['start_pos'] ?? PHP_INT_MAX);
            $window = substr($text, $from, $limit - $from);
            $window = preg_split('/\R|(?<=[.;])\s/', $window)[0];

            if (preg_match(self::DOSE, $window, $dose)) {
                $medications[$i]['value'] = $dose[1];
                $medications[$i]['unit'] = strtolower($dose[2]) === 'units' ? 'units' : strtolower($dose[2]);
            }

            $frequencies = implode('|', array_map(fn ($f) => preg_quote($f, '/'), self::FREQUENCIES));
            if (preg_match('/\b('.$frequencies.'|every \d+ hours|q\d+h)\b/i', $window, $frequency)) {
                $medications[$i]['frequency'] = strtolower($frequency[1]);
            }
        }

        return $medications;
    }
}
