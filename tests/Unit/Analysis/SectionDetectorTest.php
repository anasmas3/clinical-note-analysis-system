<?php

namespace Tests\Unit\Analysis;

use App\Analysis\FindingContext;
use App\Analysis\SectionDetector;
use PHPUnit\Framework\TestCase;

/** FR-20: sections come from known heading lines only. */
class SectionDetectorTest extends TestCase
{
    public function test_a_note_without_headings_is_one_section(): void
    {
        $sections = (new SectionDetector)->detect('Pt c/o chest pain. BP 120/80.');

        $this->assertCount(1, $sections);
        $this->assertSame('none', $sections[0]['section']);
    }

    public function test_known_headings_start_sections_and_others_do_not(): void
    {
        $text = "HPI: cough for 3 days.\nMEDICATIONS:\nLisinopril 10 mg daily\nPHYSICAL EXAMINATION:\nCardiovascular: normal\nASSESSMENT AND PLAN:\nContinue lisinopril.";
        $sections = (new SectionDetector)->detect($text);

        $this->assertSame(['history', 'medications', 'exam', 'plan'], array_column($sections, 'section'));
        $this->assertSame('exam', SectionDetector::at($sections, strpos($text, 'normal'))['section'], '"Cardiovascular:" stays in the exam');
    }

    public function test_family_history_and_allergies_carry_a_context(): void
    {
        $text = "FAMILY HISTORY:\nMother: breast cancer\nALLERGIES: penicillin\nPLAN: Allergic to sulfa drugs. Start amoxicillin.";
        $sections = (new SectionDetector)->detect($text);

        $this->assertSame('family', FindingContext::of($text, $sections, strpos($text, 'breast')));
        $this->assertSame('allergy', FindingContext::of($text, $sections, strpos($text, 'penicillin')));
        $this->assertSame('allergy', FindingContext::of($text, $sections, strpos($text, 'sulfa')), '"Allergic to" earlier in the sentence');
        $this->assertNull(FindingContext::of($text, $sections, strpos($text, 'amoxicillin')), 'a new sentence is a prescription again');

        $text = "Hx of HTN. Mother had breast cancer. Father died of MI. Her brother has asthma. Mother reports he has asthma.";
        $sections = (new SectionDetector)->detect($text);
        $this->assertNull(FindingContext::of($text, $sections, strpos($text, 'HTN')));
        $this->assertSame('family', FindingContext::of($text, $sections, strpos($text, 'breast')), 'a sentence that starts with the relative');
        $this->assertSame('family', FindingContext::of($text, $sections, strpos($text, 'MI')));
        $this->assertSame('family', FindingContext::of($text, $sections, strpos($text, 'asthma')));
        $this->assertNull(FindingContext::of($text, $sections, strrpos($text, 'asthma')), 'the mother as the one who tells');
    }
}
