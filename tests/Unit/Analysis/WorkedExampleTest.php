<?php

namespace Tests\Unit\Analysis;

/**
 * SDD 5.4: the worked example gives the expected findings and alerts. This is
 * step 3's "done when" check in the build plan.
 */
class WorkedExampleTest extends AnalysisTestCase
{
    public function test_the_worked_example_gives_the_findings_in_the_sdd(): void
    {
        [$entities, $vitals, $alerts, $summary] = $this->analyse(self::WORKED_EXAMPLE);

        $chestPain = $this->finding($entities, 'chest pain');
        $this->assertSame('symptom', $chestPain['category']);
        $this->assertTrue($chestPain['is_critical']);
        $this->assertFalse($chestPain['is_negated']);

        $this->assertTrue($this->finding($entities, 'fever')['is_negated'], 'fever is negated by "Denies"');

        $bp = collect($vitals)->firstWhere('type', 'bp');
        $this->assertSame('165/100', $bp['value']);
        $this->assertTrue($bp['is_abnormal']);
        $hr = collect($vitals)->firstWhere('type', 'hr');
        $this->assertSame('92', $hr['value']);
        $this->assertFalse($hr['is_abnormal']);

        $htn = $this->finding($entities, 'HTN');
        $this->assertSame('hypertension', $htn['term']);
        $this->assertSame('I10', $htn['icd10']);

        $amlodipine = $this->finding($entities, 'amlodipine');
        $this->assertSame(['5', 'mg', 'daily'], [$amlodipine['value'], $amlodipine['unit'], $amlodipine['frequency']]);

        $this->assertEqualsCanonicalizing(
            ['medium: High blood pressure 165/100', 'high: Critical symptom: chest pain'],
            array_map(fn ($a) => $a['severity'].': '.$a['message'], $alerts),
            'exactly the two alerts in the SDD; the negated fever raises none'
        );

        $this->assertStringContainsString('Main complaint: chest pain.', $summary);
        $this->assertStringContainsString('Medications: amlodipine 5 mg daily.', $summary);
        $this->assertStringNotContainsString('fever', $summary);
    }
}
