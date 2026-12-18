<?php

namespace App\Support;

use App\Analysis\FindingContext;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * FR-30: turns a note's text into HTML with each finding highlighted in its
 * category's colour. Negated findings and a relative's conditions are struck
 * through; a drug named as an allergy is coloured as an allergy. The text is
 * escaped piece by piece, so the note can never inject HTML.
 */
class NoteHighlighter
{
    public const CLASSES = [
        'symptom' => 'hl-symptom',
        'diagnosis' => 'hl-diagnosis',
        'history' => 'hl-diagnosis',
        'medication' => 'hl-medication',
        'treatment_plan' => 'hl-medication',
        'vital' => 'hl-vital',
        'procedure' => 'hl-other',
        'body_part' => 'hl-other',
    ];

    public const LABELS = [
        'symptom' => 'Symptom',
        'diagnosis' => 'Diagnosis',
        'history' => 'Patient history',
        'medication' => 'Medication',
        'treatment_plan' => 'Treatment plan',
        'vital' => 'Vital sign',
        'procedure' => 'Procedure',
        'body_part' => 'Body part',
    ];

    /**
     * @param  Collection<int, \App\Models\ExtractedEntity>  $findings
     * @param  list<array<string, mixed>>  $sections
     */
    public static function render(string $text, Collection $findings, array $sections): HtmlString
    {
        $contexts = self::contexts($text, $findings, $sections);
        $html = '';
        $cursor = 0;

        foreach ($findings->sortBy('start_pos') as $finding) {
            if ($finding->start_pos < $cursor || $finding->end_pos > strlen($text)) {
                continue;   // overlaps a finding already shown (rules and ML together)
            }
            $context = $contexts[$finding->id] ?? null;
            $classes = ['hl', $context === 'allergy' ? 'hl-allergy' : self::CLASSES[$finding->category]];
            if ($finding->is_negated) {
                $classes[] = $context === 'family' ? 'is-family' : 'is-negated';
            }

            $html .= e(substr($text, $cursor, $finding->start_pos - $cursor));
            $html .= '<span class="'.implode(' ', $classes).'" id="hl-'.$finding->id.'" data-finding="'.$finding->id.'" tabindex="0" title="'
                .e(self::describe($finding, $context)).'">'
                .e(substr($text, $finding->start_pos, $finding->end_pos - $finding->start_pos)).'</span>';
            $cursor = $finding->end_pos;
        }

        return new HtmlString($html.e(substr($text, $cursor)));
    }

    /** @return array<int, ?string> finding id => "family", "allergy" or null */
    public static function contexts(string $text, Collection $findings, array $sections): array
    {
        return $findings->mapWithKeys(fn ($f) => [$f->id => FindingContext::of($text, $sections, $f->start_pos)])->all();
    }

    /** The hover text: category, ICD-10 code, dose, and why it is struck through. */
    public static function describe(object $finding, ?string $context): string
    {
        $parts = [$context === 'allergy' ? 'Allergy' : self::LABELS[$finding->category]];
        if ($finding->term?->icd10_code) {
            $parts[] = 'ICD-10 '.$finding->term->icd10_code;
        }
        $dose = trim(implode(' ', array_filter([$finding->value, $finding->unit, $finding->category === 'vital' ? null : $finding->frequency])));
        if ($dose !== '' && $finding->category !== 'vital') {
            $parts[] = $dose;
        }
        if ($finding->is_negated) {
            $parts[] = $context === 'family' ? 'about a relative, not the patient' : 'negated';
        }
        if ($finding->source === 'ml') {
            $parts[] = 'found by the ML service';
        }

        return implode(', ', $parts);
    }
}
