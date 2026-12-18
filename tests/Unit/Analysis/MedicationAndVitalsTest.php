<?php

namespace Tests\Unit\Analysis;

use App\Analysis\VitalSignParser;
use App\Models\SystemSetting;

/** FR-23 doses and FR-24 vital signs. */
class MedicationAndVitalsTest extends AnalysisTestCase
{
    public function test_dose_unit_and_frequency_after_each_drug(): void
    {
        [$entities] = $this->analyse('MEDS: Metformin 1000 mg PO twice daily, Atorvastatin 40mg qhs, Albuterol PRN.');

        $this->assertSame(['1000', 'mg', 'twice daily'], $this->dose($entities, 'Metformin'));
        $this->assertSame(['40', 'mg', 'qhs'], $this->dose($entities, 'Atorvastatin'));
        $this->assertSame([null, null, 'prn'], $this->dose($entities, 'Albuterol'));
    }

    public function test_a_dose_is_not_taken_from_the_next_drug(): void
    {
        [$entities] = $this->analyse('Aspirin and lisinopril 10 mg daily.');

        $this->assertSame([null, null, null], $this->dose($entities, 'Aspirin'));
        $this->assertSame(['10', 'mg', 'daily'], $this->dose($entities, 'lisinopril'));
    }

    public function test_vital_signs_are_found_and_compared_with_the_thresholds(): void
    {
        $vitals = collect(app(VitalSignParser::class)->parse('BP 138/82, HR 128 bpm, RR 16, Temp 100.8 F, SpO2 90%, glucose 142 mg/dL'))->keyBy('type');

        $this->assertFalse($vitals['bp']['is_abnormal']);
        $this->assertTrue($vitals['hr']['is_abnormal'], 'above 120');
        $this->assertFalse($vitals['rr']['is_abnormal']);
        $this->assertSame('°F', $vitals['temp']['unit']);
        $this->assertSame(38.2, $vitals['temp']['celsius']);
        $this->assertTrue($vitals['temp']['is_abnormal']);
        $this->assertTrue($vitals['spo2']['is_abnormal'], 'below 92%');
        $this->assertFalse($vitals['glucose']['is_abnormal']);
    }

    public function test_thresholds_come_from_the_settings(): void
    {
        SystemSetting::where('setting_key', 'bp_systolic_high')->update(['setting_value' => '130']);

        $vitals = app(VitalSignParser::class)->parse('BP 138/82');

        $this->assertTrue($vitals[0]['is_abnormal']);
    }

    private function dose(array $entities, string $text): array
    {
        $e = $this->finding($entities, $text);

        return [$e['value'] ?? null, $e['unit'] ?? null, $e['frequency'] ?? null];
    }
}
