<?php

namespace App\Analysis;

/**
 * SDD 5.2: replaces tokens found in term_synonyms (e.g. HTN -> hypertension).
 * Original positions are kept.
 */
class AbbreviationExpander
{
    /**
     * @param  list<array{text: string, start: int, end: int}>  $tokens
     * @return list<array{text: string, start: int, end: int}>
     */
    public function expand(array $tokens): array
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
