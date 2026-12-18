<?php

namespace App\Analysis;

/**
 * Whether a finding is about the patient. Two cases are not:
 * - "family": in a Family history section, or after "Mother:", "Mother had", "her father has" or "family history of" in the same sentence.
 * - "allergy": in an Allergies section, or after "allergic to" / "allergy to" in the same sentence.
 * The analysis uses this to keep relatives' conditions and allergies out of
 * alerts and the summary; the review page uses it to colour them.
 */
final class FindingContext
{
    private const RELATIVES = '(?:mother|father|sister|brother|parents?|siblings?|son|daughter|grandmother|grandfather|aunt|uncle|cousin)';

    /** @param  list<array{section: string, context: ?string, heading: ?string, start: int, end: int}>  $sections */
    public static function of(string $text, array $sections, int $start): ?string
    {
        $section = SectionDetector::at($sections, $start);
        if ($section['context'] !== null) {
            return $section['context'];
        }

        // The words before the finding in the same sentence (back to a line break, ". " or "; ")
        $head = substr($text, 0, $start);
        $from = max(strrpos($head, "\n") ?: -1, strrpos($head, '. ') ?: -1, strrpos($head, '; ') ?: -1) + 1;
        $before = strtolower(substr($head, $from));

        if (preg_match('/\b(allergic to|allergy to|allergies:|allergy:)/', $before)) {
            return 'allergy';
        }
        if (preg_match('/(^\s*'.self::RELATIVES.'\s*:|\bfamily history of\b|\bfh(x)?\s*(of|:)|(^\s*|\b(his|her|patient\'s) )'.self::RELATIVES.' (has|had|with|died of)\b)/', $before)) {
            return 'family';
        }

        return null;
    }
}
