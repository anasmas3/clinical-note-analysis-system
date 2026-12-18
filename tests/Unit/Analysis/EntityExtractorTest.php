<?php

namespace Tests\Unit\Analysis;

/** FR-21, FR-22: abbreviations are expanded and the longest dictionary match wins. */
class EntityExtractorTest extends AnalysisTestCase
{
    public function test_the_longest_match_wins(): void
    {
        [$entities] = $this->analyse('Known type 2 diabetes mellitus.');

        $this->assertCount(1, $entities);
        $this->assertSame('type 2 diabetes mellitus', $entities[0]['term']);
        $this->assertSame('E11.9', $entities[0]['icd10']);
    }

    public function test_abbreviations_are_expanded_and_keep_their_place_in_the_text(): void
    {
        $text = 'Increasing SOB on exertion.';
        [$entities] = $this->analyse($text);

        $sob = $this->finding($entities, 'SOB');
        $this->assertSame('shortness of breath', $sob['term']);
        $this->assertSame(strpos($text, 'SOB'), $sob['start_pos']);
    }

    public function test_abbreviations_match_only_in_capitals(): void
    {
        [$entities] = $this->analyse('Plan: cp of the letter to the GP.');

        $this->assertNull($this->finding($entities, 'cp'), 'lower-case "cp" is not chest pain');
    }

    public function test_plurals_match_the_singular_term(): void
    {
        [$entities] = $this->analyse('Occasional headaches.');

        $this->assertSame('headache', $this->finding($entities, 'headaches')['term']);
    }

    public function test_plan_and_history_sections_set_the_category(): void
    {
        [$entities] = $this->analyse("PMH: hypertension\nPLAN: start amlodipine 5 mg daily");

        $this->assertSame('history', $this->finding($entities, 'hypertension')['category']);
        $this->assertSame('treatment_plan', $this->finding($entities, 'amlodipine')['category']);
    }
}
