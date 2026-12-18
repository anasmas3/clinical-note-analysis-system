<?php

namespace App\Services;

/**
 * SDD 5.2 and 5.5: optional scispaCy service. POSTs the note text to ml_url and
 * gives up after 3 seconds or on any error (FR-29, NFR-22). Off by default.
 */
class MlEntityClient
{
    /** @return list<array{text: string, label: string, start: int, end: int, score: float}> */
    public function entities(string $text): array
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
