<?php

namespace App\Analysis;

use App\Models\Patient;
use App\Services\SettingsService;

/**
 * SDD 5.3, FR-28: turns findings into alerts. Findings that are negated, about
 * a relative, or named as an allergy never raise alerts. One alert per rule
 * and value, so a note that repeats "chest pain" gets one alert.
 * The thresholds are for the course demonstration only, not clinical guidance.
 */
class AlertEngine
{
    /**
     * Drug classes for the drug-allergy check: an allergy to the class name
     * conflicts with any drug in it ("penicillin" allergy and amoxicillin).
     */
    public const DRUG_CLASSES = [
        'penicillin' => ['penicillin', 'amoxicillin', 'ampicillin', 'amoxicillin-clavulanate', 'piperacillin', 'flucloxacillin'],
        'sulfa' => ['sulfamethoxazole', 'trimethoprim-sulfamethoxazole', 'sulfasalazine', 'co-trimoxazole'],
        'nsaid' => ['ibuprofen', 'naproxen', 'diclofenac', 'aspirin', 'ketorolac', 'celecoxib'],
        'cephalosporin' => ['cephalexin', 'ceftriaxone', 'cefuroxime', 'cefazolin'],
        'opioid' => ['morphine', 'codeine', 'tramadol', 'oxycodone', 'hydromorphone', 'fentanyl'],
        'statin' => ['atorvastatin', 'simvastatin', 'rosuvastatin', 'pravastatin'],
    ];

    public function __construct(private SettingsService $settings) {}

    /**
     * @param  list<array<string, mixed>>  $entities
     * @param  list<array<string, mixed>>  $vitals
     * @return list<array{alert_type: string, severity: string, message: string}>
     */
    public function evaluate(Patient $patient, array $entities, array $vitals): array
    {
        $alerts = [];
        foreach ($vitals as $vital) {
            if ($alert = $this->vitalAlert($vital)) {
                $alerts[$alert['message']] = $alert;
            }
        }

        $patientFindings = array_filter($entities, fn ($e) => empty($e['is_negated']) && empty($e['context']));

        foreach ($patientFindings as $entity) {
            if (! empty($entity['is_critical'])) {
                $kind = $entity['term_category'] === 'symptom' ? 'symptom' : 'finding';
                $message = "Critical $kind: ".$entity['term'];
                $alerts[$message] = ['alert_type' => 'critical_term', 'severity' => 'high', 'message' => $message];
            }
        }

        $allergies = $patient->allergies->pluck('substance')->map(fn ($s) => strtolower(trim($s)));
        foreach ($patientFindings as $entity) {
            if ($entity['term_category'] !== 'medication') {
                continue;
            }
            foreach ($allergies as $substance) {
                if ($this->conflicts(strtolower($entity['term']), $substance)) {
                    $message = 'Drug–allergy conflict: '.$entity['term'].' (allergic to '.$substance.')';
                    $alerts[$message] = ['alert_type' => 'drug_allergy', 'severity' => 'high', 'message' => $message];
                }
            }
        }

        return array_values($alerts);
    }

    private function vitalAlert(array $vital): ?array
    {
        $s = $this->settings;

        return match ($vital['type']) {
            'bp' => match (true) {
                $vital['systolic'] >= $s->int('bp_systolic_crisis') || $vital['diastolic'] >= $s->int('bp_diastolic_crisis')
                    => $this->alert('high_bp', 'high', 'High blood pressure '.$vital['value']),
                $vital['systolic'] >= $s->int('bp_systolic_high') || $vital['diastolic'] >= $s->int('bp_diastolic_high')
                    => $this->alert('high_bp', 'medium', 'High blood pressure '.$vital['value']),
                default => null,
            },
            'spo2' => (int) $vital['value'] < $s->int('spo2_low')
                ? $this->alert('low_spo2', 'high', 'Low oxygen saturation '.$vital['value'].'%') : null,
            'temp' => $vital['celsius'] >= (float) $s->get('temp_fever_c')
                ? $this->alert('fever', 'low', 'Fever '.$vital['value'].' '.$vital['unit']) : null,
            'hr' => (int) $vital['value'] < $s->int('hr_low') || (int) $vital['value'] > $s->int('hr_high')
                ? $this->alert('abnormal_hr', 'medium', 'Abnormal heart rate '.$vital['value'].' bpm') : null,
            default => null,
        };
    }

    private function alert(string $type, string $severity, string $message): array
    {
        return ['alert_type' => $type, 'severity' => $severity, 'message' => $message];
    }

    /**
     * SDD 5.3: the drug is the allergy substance, or the substance names the drug's class:
     * "amoxicillin" conflicts with an allergy to "amoxicillin", "penicillin" or "penicillins",
     * but a codeine allergy does not block morphine.
     */
    public function conflicts(string $drug, string $substance): bool
    {
        $substance = rtrim(preg_replace('/\s+(drugs?|antibiotics?|class)$/', '', $substance), 's');
        if ($drug === $substance || str_contains($drug, $substance)) {
            return true;
        }
        foreach (self::DRUG_CLASSES as $class => $members) {
            if ($substance === $class && in_array($drug, $members, true)) {
                return true;
            }
        }

        return false;
    }
}
