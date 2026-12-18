<?php

namespace App\Analysis;

/**
 * SDD 5.2: splits text into sentences and tokens. Lower-cases a copy and keeps
 * a map from each token to its original character position, for highlighting.
 */
class TextPreprocessor
{
    /** @return list<array{text: string, start: int, end: int, tokens: list<array{text: string, start: int, end: int}>}> */
    public function sentences(string $text): array
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
