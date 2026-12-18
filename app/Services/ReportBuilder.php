<?php

namespace App\Services;

use App\Models\ClinicalNote;
use App\Models\ExtractedEntity;
use App\Models\MedicalTerm;
use App\Models\Patient;
use App\Models\VitalSign;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The three reports of the report builder (FR-38, SDD 7.4). Each report is a
 * plain array (title, filter description, columns, rows and chart figures) that
 * the page shows and ReportExporter turns into PDF, CSV or Excel (FR-39).
 */
class ReportBuilder
{
    public const TYPES = [
        'demographics' => 'Patient demographics',
        'diagnoses' => 'Diagnosis trends',
        'efficacy' => 'Treatment efficacy',
    ];

    /** Age groups: label => [youngest, oldest]. */
    public const AGE_GROUPS = [
        '0-17' => [0, 17],
        '18-39' => [18, 39],
        '40-64' => [40, 64],
        '65+' => [65, 200],
    ];

    /** Vital signs compared in the treatment efficacy report, in this order. */
    private const MEASURES = [
        'Systolic BP (mmHg)', 'Diastolic BP (mmHg)', 'Heart rate (bpm)', 'Temperature (°C)',
        'SpO2 (%)', 'Respiratory rate (/min)', 'Blood glucose (mg/dL)',
    ];

    /**
     * @param  array{type: string, from?: ?string, to?: ?string, age_group?: ?string, gender?: ?string, diagnosis?: ?int, medication?: ?int}  $filters
     * @return array{type: string, title: string, filters: string, columns: list<string>, rows: list<list<mixed>>, chart: array<string, float|int>, chartLabel: string, note: ?string}
     */
    public function build(array $filters): array
    {
        $report = match ($filters['type']) {
            'demographics' => $this->demographics($filters),
            'diagnoses' => $this->diagnoses($filters),
            'efficacy' => $this->efficacy($filters),
        };

        return $report + [
            'type' => $filters['type'],
            'title' => self::TYPES[$filters['type']],
            'filters' => $this->describe($filters),
            'note' => null,
        ];
    }

    /** FR-38: patients by age group and gender. */
    private function demographics(array $f): array
    {
        $patients = $this->patients($f)->get();
        $rows = [];
        $chart = [];
        foreach (array_keys(self::AGE_GROUPS) as $group) {
            $inGroup = $patients->filter(fn (Patient $p) => self::ageGroup($p->age()) === $group);
            $female = $inGroup->where('gender', 'female')->count();
            $male = $inGroup->where('gender', 'male')->count();
            $rows[] = [$group, $female, $male, $female + $male, $patients->count() ? round(($female + $male) / $patients->count() * 100, 1) : 0];
            $chart[$group] = $female + $male;
        }
        $rows[] = ['All ages', $patients->where('gender', 'female')->count(), $patients->where('gender', 'male')->count(), $patients->count(), $patients->isEmpty() ? 0 : 100];

        return [
            'columns' => ['Age group', 'Female', 'Male', 'Patients', 'Share (%)'],
            'rows' => $rows,
            'chart' => $chart,
            'chartLabel' => 'Patients per age group',
        ];
    }

    /** FR-38: how many notes mention each diagnosis, per month. */
    private function diagnoses(array $f): array
    {
        $entities = $this->diagnosisFindings($f)->get();

        $perMonth = $entities->groupBy(fn ($e) => $e->note->created_at->format('Y-m'))->sortKeys();
        $rows = [];
        $chart = [];
        foreach ($perMonth as $month => $group) {
            $label = Carbon::createFromFormat('!Y-m', $month)->format('M Y');
            $chart[$label] = $group->unique('note_id')->count();
            foreach ($group->groupBy('term_id') as $byTerm) {
                $rows[] = [$label, $byTerm->first()->term->term, $byTerm->first()->term->icd10_code ?? '', $byTerm->unique('note_id')->count(), $byTerm->unique(fn ($e) => $e->note->patient_id)->count()];
            }
        }
        usort($rows, fn ($a, $b) => [$this->monthKey($a[0]), -$a[3], $a[1]] <=> [$this->monthKey($b[0]), -$b[3], $b[1]]);

        return [
            'columns' => ['Month', 'Diagnosis', 'ICD-10', 'Notes', 'Patients'],
            'rows' => $rows,
            'chart' => $chart,
            'chartLabel' => 'Notes with a diagnosis per month',
        ];
    }

    /**
     * FR-38: average vital signs and symptom mentions before and after a medication
     * was started. The start is the first note that prescribes it for that patient:
     * that note and earlier ones count as "before", later notes as "after".
     */
    private function efficacy(array $f): array
    {
        $columns = ['Measure', 'Before', 'After', 'Change'];
        if (empty($f['medication'])) {
            return ['columns' => $columns, 'rows' => [], 'chart' => [], 'chartLabel' => '', 'note' => 'Choose a medication to compare before and after it was started.'];
        }

        $starts = ExtractedEntity::query()
            ->where('term_id', $f['medication'])
            ->where('is_negated', false)
            ->whereIn('category', ['medication', 'treatment_plan'])
            ->whereHas('note', fn ($q) => $q->whereIn('patient_id', $this->patients($f)->select('id')))
            ->with('note:id,patient_id,created_at')
            ->get()
            ->groupBy(fn ($e) => $e->note->patient_id)
            ->map(fn ($group) => $group->min(fn ($e) => $e->note->created_at));

        $before = collect();
        $after = collect();
        $symptoms = ['before' => [], 'after' => []];
        foreach ($starts as $patientId => $start) {
            $notes = ClinicalNote::where('patient_id', $patientId)
                ->whereIn('status', [ClinicalNote::STATUS_ANALYZED, ClinicalNote::STATUS_REVIEWED])
                ->withCount(['entities as symptoms' => fn ($q) => $q->where('category', 'symptom')->where('is_negated', false)])
                ->with('vitalSigns')
                ->get();
            foreach ($notes as $note) {
                $side = $note->created_at->lte($start) ? 'before' : 'after';
                $symptoms[$side][] = $note->symptoms;
                foreach ($note->vitalSigns as $vital) {
                    foreach (self::measuresOf($vital) as $measure => $value) {
                        ($side === 'before' ? $before : $after)->push(['measure' => $measure, 'value' => $value]);
                    }
                }
            }
        }

        $rows = [];
        foreach (self::MEASURES as $measure) {
            $b = $before->where('measure', $measure)->avg('value');
            $a = $after->where('measure', $measure)->avg('value');
            if ($b === null && $a === null) {
                continue;
            }
            $rows[] = [$measure, $this->round($b), $this->round($a), $b !== null && $a !== null ? $this->round($a - $b, true) : ''];
        }
        $sb = $symptoms['before'] ? array_sum($symptoms['before']) / count($symptoms['before']) : null;
        $sa = $symptoms['after'] ? array_sum($symptoms['after']) / count($symptoms['after']) : null;
        $rows[] = ['Symptom mentions per note', $this->round($sb), $this->round($sa), $sb !== null && $sa !== null ? $this->round($sa - $sb, true) : ''];
        $chart = ['Symptoms before' => round($sb ?? 0, 1), 'Symptoms after' => round($sa ?? 0, 1)];

        $afterNotes = count($symptoms['after']);

        return [
            'columns' => $columns,
            'rows' => $starts->isEmpty() ? [] : $rows,
            'chart' => $starts->isEmpty() ? [] : $chart,
            'chartLabel' => 'Symptom mentions per note',
            'note' => match (true) {
                $starts->isEmpty() => 'No patient in these filters has a note that prescribes this medication.',
                $afterNotes === 0 => $starts->count().' '.str('patient')->plural($starts->count()).' started it, but none has a note written after the start yet, so "After" is empty.',
                default => $starts->count().' '.str('patient')->plural($starts->count()).' started it; '.count($symptoms['before']).' notes before and '.$afterNotes.' after.',
            },
        ];
    }

    /** Patients matching the age group, gender, diagnosis and date filters. */
    private function patients(array $f): Builder
    {
        return Patient::query()
            ->when($f['gender'] ?? null, fn ($q, $g) => $q->where('gender', $g))
            ->when($f['age_group'] ?? null, function ($q, $group) {
                [$min, $max] = self::AGE_GROUPS[$group];
                $q->whereBetween('date_of_birth', [now()->subYears($max + 1)->addDay()->toDateString(), now()->subYears($min)->toDateString()]);
            })
            ->when($f['diagnosis'] ?? null, fn ($q, $termId) => $q->whereHas('notes.entities', fn ($q) => $q->where('term_id', $termId)->where('is_negated', false)))
            ->when(($f['from'] ?? null) || ($f['to'] ?? null), fn ($q) => $q->whereHas('notes', fn ($q) => $this->inDates($q, $f)));
    }

    private function diagnosisFindings(array $f): Builder
    {
        return ExtractedEntity::query()
            ->with(['term', 'note:id,patient_id,created_at'])
            ->where('is_negated', false)
            ->whereIn('category', ['diagnosis', 'history'])
            ->whereHas('term', fn ($q) => $q->where('category', 'diagnosis'))
            ->when($f['diagnosis'] ?? null, fn ($q, $termId) => $q->where('term_id', $termId))
            ->whereHas('note', fn ($q) => $this->inDates($q, $f)
                ->whereIn('patient_id', $this->patients(['diagnosis' => null] + $f)->select('id')));
    }

    private function inDates(Builder $q, array $f): Builder
    {
        return $q->when($f['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->when($f['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<', Carbon::parse($to)->addDay()->toDateString()));
    }

    /** @return array<string, float> measure => value */
    public static function measuresOf(VitalSign $vital): array
    {
        $number = (float) $vital->value;

        return match ($vital->type) {
            'bp' => str_contains($vital->value, '/')
                ? ['Systolic BP (mmHg)' => (float) strtok($vital->value, '/'), 'Diastolic BP (mmHg)' => (float) substr($vital->value, strpos($vital->value, '/') + 1)]
                : [],
            'temp' => ['Temperature (°C)' => str_contains($vital->unit, 'F') ? round(($number - 32) * 5 / 9, 1) : $number],
            'hr' => ['Heart rate (bpm)' => $number],
            'spo2' => ['SpO2 (%)' => $number],
            'rr' => ['Respiratory rate (/min)' => $number],
            'glucose' => ['Blood glucose (mg/dL)' => $number],
            default => [],
        };
    }

    public static function ageGroup(int $age): string
    {
        foreach (self::AGE_GROUPS as $label => [$min, $max]) {
            if ($age >= $min && $age <= $max) {
                return $label;
            }
        }

        return '65+';
    }

    /** One sentence describing the filters, shown on the page and in exports. */
    private function describe(array $f): string
    {
        $parts = [];
        if ($f['from'] ?? null) {
            $parts[] = 'from '.Carbon::parse($f['from'])->format('j M Y');
        }
        if ($f['to'] ?? null) {
            $parts[] = 'until '.Carbon::parse($f['to'])->format('j M Y');
        }
        if ($f['age_group'] ?? null) {
            $parts[] = 'aged '.$f['age_group'];
        }
        if ($f['gender'] ?? null) {
            $parts[] = $f['gender'].' patients';
        }
        if ($f['diagnosis'] ?? null) {
            $parts[] = 'with '.MedicalTerm::find($f['diagnosis'])?->term;
        }
        if (($f['type'] === 'efficacy') && ($f['medication'] ?? null)) {
            $parts[] = 'medication '.MedicalTerm::find($f['medication'])?->term;
        }

        return $parts ? 'Filters: '.implode(', ', $parts).'.' : 'All patients and dates.';
    }

    private function round(?float $value, bool $signed = false): string
    {
        if ($value === null) {
            return '';
        }
        $text = number_format($value, 1);

        return $signed && $value > 0 ? '+'.$text : $text;
    }

    private function monthKey(string $label): string
    {
        return Carbon::createFromFormat('!M Y', $label)->format('Y-m');
    }
}
