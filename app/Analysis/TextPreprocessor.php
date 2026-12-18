<?php

namespace App\Analysis;

/**
 * SDD 5.2: splits text into sentences and tokens. Each token keeps its
 * original character positions (start, end) for highlighting, and a lower-case
 * copy ("norm") that the later steps match on.
 *
 * A sentence ends at . ! ? or ; followed by a space, or at a line break:
 * clinical notes are written in lines, and a decimal such as 98.4 is not a break.
 */
class TextPreprocessor
{
    /** A word: letters and digits, joined by - / . ' inside it (tension-type, 165/100, 98.4, SpO2). */
    private const TOKEN = "/[A-Za-z0-9]+(?:[-\\/.'][A-Za-z0-9]+)*/";

    /** @return list<array{text: string, start: int, end: int, tokens: list<array{text: string, norm: string, start: int, end: int}>}> */
    public function sentences(string $text): array
    {
        $sentences = [];
        $parts = preg_split('/(?<=[.!?;])[ \t]+|\R/', $text, -1, PREG_SPLIT_OFFSET_CAPTURE | PREG_SPLIT_NO_EMPTY);

        foreach ($parts as [$piece, $offset]) {
            if (trim($piece) === '') {
                continue;
            }
            $sentences[] = [
                'text' => $piece,
                'start' => $offset,
                'end' => $offset + strlen($piece),
                'tokens' => $this->tokens($piece, $offset),
            ];
        }

        return $sentences;
    }

    /** @return list<array{text: string, norm: string, start: int, end: int}> */
    public function tokens(string $text, int $offset = 0): array
    {
        preg_match_all(self::TOKEN, $text, $matches, PREG_OFFSET_CAPTURE);

        return array_map(fn ($m) => [
            'text' => $m[0],
            'norm' => strtolower($m[0]),
            'start' => $offset + $m[1],
            'end' => $offset + $m[1] + strlen($m[0]),
        ], $matches[0]);
    }
}
