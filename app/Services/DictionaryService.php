<?php

namespace App\Services;

use App\Analysis\Dictionary;
use App\Models\ExtractedEntity;
use App\Models\MedicalTerm;
use App\Models\TermSynonym;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Changes to the medical dictionary (FR-35, SDD screen 19). The analysis engine
 * reads the dictionary again before every note, so a term added here is found
 * in the next note analysed.
 */
class DictionaryService
{
    /** Which dictionary category a finding's category belongs to. */
    public const TERM_CATEGORY = [
        'symptom' => 'symptom',
        'diagnosis' => 'diagnosis',
        'history' => 'diagnosis',
        'medication' => 'medication',
        'treatment_plan' => 'medication',
        'procedure' => 'procedure',
        'body_part' => 'body_part',
    ];

    public function __construct(private AuditLogger $audit) {}

    /** The term this name or synonym already belongs to, if any. */
    public function find(string $name): ?MedicalTerm
    {
        $name = mb_strtolower(trim($name));

        return MedicalTerm::whereRaw('LOWER(term) = ?', [$name])->first()
            ?? TermSynonym::whereRaw('LOWER(synonym) = ?', [$name])->first()?->term;
    }

    /** @param  array{term: string, category: string, icd10_code?: ?string, is_critical?: bool}  $data */
    public function addTerm(array $data): MedicalTerm
    {
        return DB::transaction(function () use ($data) {
            $term = MedicalTerm::create([
                'term' => mb_strtolower(trim($data['term'])),
                'category' => $data['category'],
                'icd10_code' => ! empty($data['icd10_code']) ? strtoupper(trim($data['icd10_code'])) : null,
                'is_critical' => (bool) ($data['is_critical'] ?? false),
            ]);
            $this->audit->log('dictionary_add', $term);
            $this->linkMissedFindings($term, $term->term);

            return $term;
        });
    }

    public function addSynonym(MedicalTerm $term, string $synonym): TermSynonym
    {
        return DB::transaction(function () use ($term, $synonym) {
            $row = $term->synonyms()->create(['synonym' => trim($synonym)]);
            $this->audit->log('dictionary_add', $row);
            $this->linkMissedFindings($term, $row->synonym);

            return $row;
        });
    }

    public function removeSynonym(TermSynonym $synonym): void
    {
        $this->audit->log('dictionary_remove', $synonym);
        $synonym->delete();
    }

    /**
     * Findings that doctors added by hand because CNAS missed them: no dictionary
     * term, not a vital sign, not from the ML service. Grouped by their text,
     * most frequent first (FR-35).
     *
     * @return Collection<int, object{text: string, category: string, times: int, notes: int, last_seen: string}>
     */
    public function missedTerms(int $limit = 20): Collection
    {
        return ExtractedEntity::query()
            ->whereNull('term_id')
            ->where('source', 'rules')
            ->where('category', '!=', 'vital')
            ->selectRaw('LOWER(entity_text) as text, category, COUNT(*) as times, COUNT(DISTINCT note_id) as notes, MAX(created_at) as last_seen')
            ->groupByRaw('LOWER(entity_text), category')
            ->orderByDesc('times')
            ->orderByDesc('last_seen')
            ->limit($limit)
            ->get();
    }

    /** Points the hand-added findings with this text at the new term, so they leave the missed list. */
    private function linkMissedFindings(MedicalTerm $term, string $text): void
    {
        ExtractedEntity::whereNull('term_id')
            ->where('category', '!=', 'vital')
            ->whereRaw('LOWER(entity_text) = ?', [mb_strtolower($text)])
            ->update(['term_id' => $term->id]);

    }

    /** The Dictionary class decides which synonyms are case-sensitive abbreviations. */
    public static function isAbbreviation(string $synonym): bool
    {
        return Dictionary::isAbbreviation($synonym);
    }
}
