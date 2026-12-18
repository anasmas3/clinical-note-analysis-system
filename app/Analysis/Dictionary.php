<?php

namespace App\Analysis;

use App\Models\MedicalTerm;

/**
 * The medical dictionary (medical_terms and term_synonyms) loaded into PHP
 * arrays (SDD 5.2), shared by AbbreviationExpander and EntityExtractor.
 * NoteAnalyzer calls fresh() before each analysis, so a term added from
 * Feedback Review or the Dictionary page is used by the next note analysed (FR-35).
 */
class Dictionary
{
    /** @var array<string, array{id: int, term: string, category: string, icd10: ?string, critical: bool}>|null phrase => term */
    private ?array $phrases = null;

    /** @var array<string, string>|null abbreviation as written (e.g. HTN) => term */
    private ?array $abbreviations = null;

    private int $longest = 1;

    /** Forget the loaded terms; they are read again from the database when next needed. */
    public function fresh(): void
    {
        $this->phrases = null;
        $this->abbreviations = null;
        $this->longest = 1;
    }

    /** Find a term by its name or any synonym, in lower case. */
    public function lookup(string $phrase): ?array
    {
        $this->load();

        return $this->phrases[$phrase] ?? null;
    }

    /**
     * Short all-capital synonyms (HTN, SOB, CP) that are matched case-sensitively,
     * so "PE" is pulmonary embolism but "pe" in a word list is not.
     *
     * @return array<string, string>
     */
    public function abbreviations(): array
    {
        $this->load();

        return $this->abbreviations;
    }

    /** Words in the longest phrase, capped at 5 (SDD 5.2). */
    public function longestPhrase(): int
    {
        $this->load();

        return min(5, $this->longest);
    }

    private function load(): void
    {
        if ($this->phrases !== null) {
            return;
        }
        $this->phrases = [];
        $this->abbreviations = [];

        foreach (MedicalTerm::with('synonyms')->get() as $term) {
            $entry = [
                'id' => $term->id,
                'term' => $term->term,
                'category' => $term->category,
                'icd10' => $term->icd10_code,
                'critical' => (bool) $term->is_critical,
            ];
            $this->add(strtolower($term->term), $entry);

            foreach ($term->synonyms as $synonym) {
                if (self::isAbbreviation($synonym->synonym)) {
                    $this->abbreviations[$synonym->synonym] = strtolower($term->term);
                } else {
                    $this->add(strtolower($synonym->synonym), $entry);
                }
            }
        }
    }

    private function add(string $phrase, array $entry): void
    {
        $this->phrases[$phrase] ??= $entry;
        $this->longest = max($this->longest, count(preg_split('/\s+/', $phrase)));
    }

    /** "HTN", "T2DM", "AFib": short, with at least two capitals and no spaces. */
    public static function isAbbreviation(string $synonym): bool
    {
        return strlen($synonym) <= 5
            && ! str_contains($synonym, ' ')
            && preg_match_all('/[A-Z]/', $synonym) >= 2;
    }
}
