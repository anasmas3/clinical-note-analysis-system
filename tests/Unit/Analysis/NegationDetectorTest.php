<?php

namespace Tests\Unit\Analysis;

/** FR-26: negation triggers up to 5 words before a finding, in the same sentence. */
class NegationDetectorTest extends AnalysisTestCase
{
    public function test_every_finding_in_a_denied_list_is_negated(): void
    {
        [$entities] = $this->analyse('Denies cough, shortness of breath, or wheezing.');

        foreach (['cough', 'shortness of breath', 'wheezing'] as $text) {
            $this->assertTrue($this->finding($entities, $text)['is_negated'], "$text is negated");
        }
    }

    public function test_the_window_is_five_words_and_stays_in_the_sentence(): void
    {
        [$entities] = $this->analyse('No recent travel or sick contacts at home, fever. Patient has a cough.');

        $this->assertFalse($this->finding($entities, 'fever')['is_negated'], 'more than 5 words after "No"');
        $this->assertFalse($this->finding($entities, 'cough')['is_negated'], 'a new sentence');
    }

    public function test_but_ends_the_window(): void
    {
        [$entities] = $this->analyse('No fever but persistent cough.');

        $this->assertTrue($this->finding($entities, 'fever')['is_negated']);
        $this->assertFalse($this->finding($entities, 'cough')['is_negated']);
    }

    public function test_ruled_out_before_or_after_the_finding(): void
    {
        [$entities] = $this->analyse('Ruled out pulmonary embolism. Pneumonia was ruled out.');

        $this->assertTrue($this->finding($entities, 'pulmonary embolism')['is_negated']);
        $this->assertTrue($this->finding($entities, 'Pneumonia')['is_negated']);
    }

    public function test_a_relatives_condition_is_not_about_the_patient(): void
    {
        [$entities, , $alerts] = $this->analyse("FAMILY HISTORY:\nFather: myocardial infarction at 65");

        $mi = $this->finding($entities, 'myocardial infarction');
        $this->assertTrue($mi['is_negated']);
        $this->assertSame('family', $mi['context']);
        $this->assertSame([], $alerts, 'a relative\'s critical diagnosis raises no alert');
    }
}
