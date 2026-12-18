<?php

namespace App\Analysis;

/**
 * SDD 5.2, FR-22: matches word sequences (up to 5 words) against the
 * dictionary, longest match first, so "type 2 diabetes mellitus" wins over
 * "diabetes". A plural ("headaches") also matches its singular term.
 */
class EntityExtractor
{
    public function __construct(private Dictionary $dictionary) {}

    /**
     * @param  list<array{text: string, norm: string, start: int, end: int}>  $tokens  one sentence's tokens
     * @return list<array<string, mixed>>  entity rows (without note_id and section)
     */
    public function extract(array $tokens): array
    {
        $entities = [];
        $count = count($tokens);
        $longest = $this->dictionary->longestPhrase();
        $i = 0;

        while ($i < $count) {
            $match = null;
            for ($n = min($longest, $count - $i); $n >= 1; $n--) {
                $phrase = implode(' ', array_column(array_slice($tokens, $i, $n), 'norm'));
                $term = $this->dictionary->lookup($phrase)
                    ?? (str_ends_with($phrase, 's') ? $this->dictionary->lookup(substr($phrase, 0, -1)) : null);
                if ($term !== null) {
                    $match = [$term, $n];
                    break;
                }
            }

            if ($match === null) {
                $i++;

                continue;
            }

            [$term, $n] = $match;
            $entities[] = [
                'term_id' => $term['id'],
                'term' => $term['term'],
                'term_category' => $term['category'],
                'category' => $term['category'],
                'icd10' => $term['icd10'],
                'is_critical' => $term['critical'],
                'start_pos' => $tokens[$i]['start'],
                'end_pos' => $tokens[$i + $n - 1]['end'],
                'is_negated' => false,
                'source' => 'rules',
                'confidence' => 1,
            ];
            $i += $n;
        }

        return $entities;
    }
}
