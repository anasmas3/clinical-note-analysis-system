<?php

namespace Tests\Unit\Analysis;

use App\Analysis\AlertEngine;

/** SDD 5.3, FR-28: the alert rules and their severities. */
class AlertEngineTest extends AnalysisTestCase
{
    public function test_vital_sign_rules(): void
    {
        [, , $alerts] = $this->analyse('BP 185/110. SpO2 89%. Temp 38.5 C. HR 45.');

        $this->assertEqualsCanonicalizing([
            'high_bp high High blood pressure 185/110',
            'low_spo2 high Low oxygen saturation 89%',
            'fever low Fever 38.5 °C',
            'abnormal_hr medium Abnormal heart rate 45 bpm',
        ], array_map(fn ($a) => "{$a['alert_type']} {$a['severity']} {$a['message']}", $alerts));
    }

    public function test_drug_allergy_conflict_by_name_or_class(): void
    {
        [, , $alerts] = $this->analyse('Start amoxicillin 500 mg tid.', ['penicillin']);

        $this->assertSame(['Drug–allergy conflict: amoxicillin (allergic to penicillin)'], array_column($alerts, 'message'));
        $this->assertSame('high', $alerts[0]['severity']);
    }

    public function test_an_allergy_named_in_the_note_is_not_a_prescription(): void
    {
        [, , $alerts] = $this->analyse('Allergic to penicillin.', ['penicillin']);

        $this->assertSame([], $alerts);
    }

    public function test_drugs_in_the_same_class_do_not_conflict_unless_the_allergy_names_the_class(): void
    {
        $engine = app(AlertEngine::class);

        $this->assertTrue($engine->conflicts('amoxicillin', 'penicillins'));
        $this->assertTrue($engine->conflicts('sulfamethoxazole', 'sulfa drugs'));
        $this->assertFalse($engine->conflicts('morphine', 'codeine'));
    }

    public function test_negated_critical_terms_raise_no_alert_and_repeats_raise_one(): void
    {
        [, , $negated] = $this->analyse('Denies chest pain.');
        [, , $repeated] = $this->analyse('Chest pain at rest. Chest pain again today.');

        $this->assertSame([], $negated);
        $this->assertCount(1, $repeated);
    }
}
