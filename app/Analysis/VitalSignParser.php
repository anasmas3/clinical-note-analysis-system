<?php

namespace App\Analysis;

use App\Services\SettingsService;

/**
 * SDD 5.2, FR-24: finds vital signs with one pattern per vital and marks a
 * value abnormal when it is outside the thresholds in the settings (SDD 5.3).
 * The thresholds are for the course demonstration only, not clinical guidance.
 */
class VitalSignParser
{
    /** type => [pattern, unit] */
    private const PATTERNS = [
        'bp' => ['/\b(?:BP|blood pressure)\s*:?\s*(\d{2,3})\s*\/\s*(\d{2,3})/i', 'mmHg'],
        'hr' => ['/\b(?:HR|heart rate|pulse(?: rate)?)\s*:?\s*(\d{2,3})\b/i', 'bpm'],
        // Case-sensitive, so a lone capital "T" counts but the word "t" does not
        'temp' => ['/\b(?:[Tt]emp(?:erature)?|TEMP|T)\s*:?\s*(\d{2,3}(?:\.\d)?)\s*(?:°)?\s*([CF])?\b/', '°C'],
        'spo2' => ['/\b(?:SpO2|O2 sat(?:uration)?|oxygen saturation|sats)\s*:?\s*(\d{2,3})\s*%?/i', '%'],
        'rr' => ['/\b(?:RR|resp(?:iratory)? rate)\s*:?\s*(\d{1,2})\b/i', '/min'],
        'glucose' => ['/\b(?:blood glucose|fasting glucose|glucose|blood sugar|BG)\s*:?\s*(\d{2,3})\b/i', 'mg/dL'],
    ];

    public function __construct(private SettingsService $settings) {}

    /** @return list<array<string, mixed>>  rows for vital_signs, with start_pos and end_pos for highlighting */
    public function parse(string $text): array
    {
        $vitals = [];

        foreach (self::PATTERNS as $type => [$pattern, $unit]) {
            preg_match_all($pattern, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

            foreach ($matches as $match) {
                $vital = $this->reading($type, $unit, $match);
                if ($vital !== null) {
                    $vitals[] = $vital + [
                        'start_pos' => $match[0][1],
                        'end_pos' => $match[0][1] + strlen(rtrim($match[0][0])),
                        'entity_text' => rtrim($match[0][0]),
                    ];
                }
            }
        }

        usort($vitals, fn ($a, $b) => $a['start_pos'] <=> $b['start_pos']);

        return $vitals;
    }

    /** @param  array<int, array{0: string, 1: int}>  $match */
    private function reading(string $type, string $unit, array $match): ?array
    {
        $s = $this->settings;

        switch ($type) {
            case 'bp':
                [$sys, $dia] = [(int) $match[1][0], (int) $match[2][0]];
                if ($sys < 50 || $dia < 20 || $sys <= $dia) {
                    return null;
                }

                return [
                    'type' => 'bp', 'value' => "$sys/$dia", 'unit' => $unit,
                    'is_abnormal' => $sys >= $s->int('bp_systolic_high') || $dia >= $s->int('bp_diastolic_high'),
                    'systolic' => $sys, 'diastolic' => $dia,
                ];

            case 'temp':
                $value = (float) $match[1][0];
                $scale = strtoupper($match[2][0] ?? '') ?: ($value > 45 ? 'F' : 'C');
                $celsius = $scale === 'F' ? ($value - 32) * 5 / 9 : $value;
                if ($celsius < 30 || $celsius > 45) {
                    return null;
                }

                return [
                    'type' => 'temp', 'value' => (string) $value, 'unit' => $scale === 'F' ? '°F' : '°C',
                    'is_abnormal' => $celsius >= (float) $s->get('temp_fever_c'),
                    'celsius' => round($celsius, 1),
                ];

            default:
                $value = (int) $match[1][0];
                $abnormal = match ($type) {
                    'hr' => $value < $s->int('hr_low') || $value > $s->int('hr_high'),
                    'spo2' => $value < $s->int('spo2_low'),
                    'rr' => $value < $s->int('rr_low') || $value > $s->int('rr_high'),
                    'glucose' => $value < $s->int('glucose_low') || $value > $s->int('glucose_high'),
                };
                if (($type === 'spo2' && $value > 100) || $value === 0) {
                    return null;
                }

                return ['type' => $type, 'value' => (string) $value, 'unit' => $unit, 'is_abnormal' => $abnormal];
        }
    }
}
