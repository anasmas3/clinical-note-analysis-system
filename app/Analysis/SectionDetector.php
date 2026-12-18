<?php

namespace App\Analysis;

/**
 * SDD 5.2: finds the note's sections from heading lines, e.g. ^(HPI|History|PMH|Hx)\s*:.
 * No headings means one section, "none".
 */
class SectionDetector
{
    /** @return list<array{section: string, start: int, end: int}> */
    public function detect(string $text): array
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
