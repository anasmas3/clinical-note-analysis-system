<?php

namespace Tests\Unit\Analysis;

use App\Analysis\TextPreprocessor;
use PHPUnit\Framework\TestCase;

/** SDD 5.2: sentences and tokens keep their original positions. */
class TextPreprocessorTest extends TestCase
{
    public function test_sentences_end_at_full_stops_and_line_breaks_but_not_in_decimals(): void
    {
        $text = "Temp 98.4 F. Denies fever\nBP 120/80";
        $sentences = (new TextPreprocessor)->sentences($text);

        $this->assertSame(['Temp 98.4 F.', 'Denies fever', 'BP 120/80'], array_column($sentences, 'text'));
    }

    public function test_tokens_keep_their_positions_and_a_lower_case_copy(): void
    {
        $text = 'Hx of HTN, on tension-type meds 165/100';
        $tokens = (new TextPreprocessor)->tokens($text);

        $this->assertSame(['Hx', 'of', 'HTN', 'on', 'tension-type', 'meds', '165/100'], array_column($tokens, 'text'));
        $htn = $tokens[2];
        $this->assertSame('htn', $htn['norm']);
        $this->assertSame('HTN', substr($text, $htn['start'], $htn['end'] - $htn['start']));
    }
}
