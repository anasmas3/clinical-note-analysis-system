<?php

namespace App\Analysis;

/**
 * SDD 5.2: matches n-grams (up to 5 words) against medical_terms, longest match first.
 * The dictionary is loaded once per request into an array keyed by term.
 */
class EntityExtractor
{
    /**
     * @param  list<array{text: string, start: int, end: int}>  $tokens
     * @return list<array<string, mixed>>  entity rows
     */
    public function extract(array $tokens): array
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
