<?php

namespace App\Analysis;

/**
 * SDD 5.2, FR-21: replaces abbreviations found in term_synonyms with the term
 * they stand for ("HTN" -> "hypertension", "SOB" -> "shortness of breath").
 * Only the token's "norm" changes; its text and positions stay as written,
 * so the highlight still covers "HTN". Abbreviations match case-sensitively.
 */
class AbbreviationExpander
{
    public function __construct(private Dictionary $dictionary) {}

    /**
     * @param  list<array{text: string, norm: string, start: int, end: int}>  $tokens
     * @return list<array{text: string, norm: string, start: int, end: int, expanded?: bool}>
     */
    public function expand(array $tokens): array
    {
        $abbreviations = $this->dictionary->abbreviations();

        return array_map(function (array $token) use ($abbreviations) {
            if (isset($abbreviations[$token['text']])) {
                $token['norm'] = $abbreviations[$token['text']];
                $token['expanded'] = true;
            }

            return $token;
        }, $tokens);
    }
}
