<?php

namespace App\Analysis;

/**
 * SDD 5.2, FR-20: finds the note's sections from heading lines such as
 * "HPI:", "PAST MEDICAL HISTORY:" or "Plan:". Only known headings start a
 * section, so "Cardiovascular:" inside an exam stays in the exam.
 * A note without headings is one section, "none".
 *
 * Each section also carries a context: "family" for Family history (those
 * findings are about relatives, not the patient) and "allergy" for Allergies
 * (a drug named there is an allergy, not a prescription).
 */
class SectionDetector
{
    /** Heading text (lower case) => [section, context] */
    public const HEADINGS = [
        // history
        'chief complaint' => ['history', null], 'cc' => ['history', null],
        'presenting complaint' => ['history', null], 'reason for consultation' => ['history', null],
        'reason for visit' => ['history', null], 'hpi' => ['history', null],
        'history' => ['history', null], 'history of present illness' => ['history', null],
        'present illness' => ['history', null], 'pmh' => ['history', null], 'hx' => ['history', null],
        'past medical history' => ['history', null], 'medical history' => ['history', null],
        'past history' => ['history', null], 'past surgical history' => ['history', null],
        'surgical history' => ['history', null], 'social history' => ['history', null],
        'review of systems' => ['history', null], 'ros' => ['history', null],
        'subjective' => ['history', null], 'immunizations' => ['history', null],
        'family history' => ['history', 'family'], 'fh' => ['history', 'family'], 'fhx' => ['history', 'family'],
        'allergies' => ['history', 'allergy'], 'allergy' => ['history', 'allergy'],
        'drug allergies' => ['history', 'allergy'],
        // medications
        'medications' => ['medications', null], 'medication' => ['medications', null],
        'meds' => ['medications', null], 'current medications' => ['medications', null],
        'home medications' => ['medications', null], 'medications on admission' => ['medications', null],
        'discharge medications' => ['medications', null], 'rx' => ['medications', null],
        // exam
        'physical examination' => ['exam', null], 'physical exam' => ['exam', null],
        'examination' => ['exam', null], 'exam' => ['exam', null], 'pe' => ['exam', null],
        'vitals' => ['exam', null], 'vital signs' => ['exam', null], 'objective' => ['exam', null],
        'laboratory results' => ['exam', null], 'lab results' => ['exam', null], 'labs' => ['exam', null],
        'investigations' => ['exam', null], 'diagnostic results' => ['exam', null],
        'results' => ['exam', null], 'imaging' => ['exam', null],
        // assessment
        'assessment' => ['assessment', null], 'impression' => ['assessment', null],
        'clinical impression' => ['assessment', null], 'diagnosis' => ['assessment', null],
        'diagnoses' => ['assessment', null],
        // plan
        'plan' => ['plan', null], 'assessment and plan' => ['plan', null], 'a/p' => ['plan', null],
        'treatment plan' => ['plan', null], 'follow-up' => ['plan', null], 'follow up' => ['plan', null],
        'recommendations' => ['plan', null], 'disposition' => ['plan', null], 'discharge plan' => ['plan', null],
    ];

    /** @return list<array{section: string, context: ?string, heading: ?string, start: int, end: int}> */
    public function detect(string $text): array
    {
        $length = strlen($text);
        $sections = [];
        $current = ['section' => 'none', 'context' => null, 'heading' => null, 'start' => 0];

        preg_match_all('/^[ \t]*([A-Za-z][A-Za-z \/&-]{0,40}?)[ \t]*:/m', $text, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[1] as $i => [$heading, $offset]) {
            $key = strtolower(preg_replace('/\s+/', ' ', trim($heading)));
            if (! isset(self::HEADINGS[$key])) {
                continue;
            }
            $lineStart = $matches[0][$i][1];
            if ($lineStart > $current['start'] || $current['heading'] !== null) {
                $sections[] = $current + ['end' => $lineStart];
            }
            [$section, $context] = self::HEADINGS[$key];
            $current = ['section' => $section, 'context' => $context, 'heading' => trim($heading), 'start' => $lineStart];
        }
        $sections[] = $current + ['end' => $length];

        // Drop an empty leading "none" piece (a note that starts with a heading)
        return array_values(array_filter($sections, fn ($s) => $s['end'] > $s['start'] || count($sections) === 1));
    }

    /**
     * The section a character position falls in.
     *
     * @param  list<array{section: string, context: ?string, heading: ?string, start: int, end: int}>  $sections
     * @return array{section: string, context: ?string, heading: ?string, start: int, end: int}
     */
    public static function at(array $sections, int $position): array
    {
        foreach ($sections as $section) {
            if ($position >= $section['start'] && $position < $section['end']) {
                return $section;
            }
        }

        return end($sections) ?: ['section' => 'none', 'context' => null, 'heading' => null, 'start' => 0, 'end' => 0];
    }
}
