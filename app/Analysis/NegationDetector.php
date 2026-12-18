<?php

namespace App\Analysis;

/**
 * SDD 5.2: a trigger (no, denies, without, negative for, ruled out) up to 5 words
 * before an entity in the same sentence negates it; but/however end the window.
 */
class NegationDetector
{
    /**
     * @param  list<array<string, mixed>>  $sentences
     * @param  list<array<string, mixed>>  $entities
     * @return list<array<string, mixed>>  the entities with is_negated set
     */
    public function apply(array $sentences, array $entities): array
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
