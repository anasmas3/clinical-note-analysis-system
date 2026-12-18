<?php

namespace App\Analysis;

/**
 * SDD 5.2, FR-26: a finding is negated when a trigger (no, denies, without,
 * negative for, ruled out) comes up to 5 words before it in the same sentence.
 * "but" and "however" end the window. Words that belong to other findings are
 * not counted, so in "Denies cough, shortness of breath, or wheezing" all three
 * findings are negated. "ruled out" written after a finding also negates it.
 */
class NegationDetector
{
    private const WINDOW = 5;

    private const TRIGGERS = ['no', 'not', 'denies', 'denied', 'deny', 'denying', 'without', 'negative for', 'ruled out', 'free of', 'absence of'];

    private const TERMINATORS = ['but', 'however', 'although', 'though', 'except', 'apart from'];

    /**
     * @param  list<array{text: string, start: int, end: int, tokens: list<array{text: string, norm: string, start: int, end: int}>}>  $sentences
     * @param  list<array<string, mixed>>  $entities
     * @return list<array<string, mixed>>  the entities with is_negated set
     */
    public function apply(array $sentences, array $entities): array
    {
        foreach ($entities as $i => $entity) {
            $sentence = $this->sentenceOf($sentences, $entity['start_pos']);
            if ($sentence !== null && $this->isNegated($sentence['tokens'], $entity, $entities)) {
                $entities[$i]['is_negated'] = true;
            }
        }

        return $entities;
    }

    private function isNegated(array $tokens, array $entity, array $entities): bool
    {
        $before = array_values(array_filter($tokens, fn ($t) => $t['end'] <= $entity['start_pos']));
        $words = [];

        // Walk back from the finding, skipping words that are part of other findings
        for ($i = count($before) - 1; $i >= 0 && count($words) < self::WINDOW + 1; $i--) {
            if ($this->insideOtherEntity($before[$i], $entities, $entity)) {
                continue;
            }
            array_unshift($words, $before[$i]['norm']);
            $phrase = implode(' ', array_slice($words, 0, 2));
            if (in_array($words[0], self::TERMINATORS, true) || in_array($phrase, self::TERMINATORS, true)) {
                return false;
            }
            if (in_array($words[0], self::TRIGGERS, true) || in_array($phrase, self::TRIGGERS, true)) {
                return true;
            }
        }

        // "... was ruled out" just after the finding
        $after = array_values(array_filter($tokens, fn ($t) => $t['start'] >= $entity['end_pos']));
        $next = implode(' ', array_column(array_slice($after, 0, 4), 'norm'));

        return (bool) preg_match('/^(?:(?:was|has been|is|were|been) )?(?:ruled out|excluded|negative)\b/', $next);
    }

    private function insideOtherEntity(array $token, array $entities, array $self): bool
    {
        foreach ($entities as $other) {
            if ($other['start_pos'] !== $self['start_pos']
                && $token['start'] >= $other['start_pos'] && $token['end'] <= $other['end_pos']) {
                return true;
            }
        }

        return false;
    }

    private function sentenceOf(array $sentences, int $position): ?array
    {
        foreach ($sentences as $sentence) {
            if ($position >= $sentence['start'] && $position < $sentence['end']) {
                return $sentence;
            }
        }

        return null;
    }
}
