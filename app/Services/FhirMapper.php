<?php

namespace App\Services;

use App\Analysis\NoteAnalyzer;
use App\Models\ClinicalNote;
use App\Models\ExtractedEntity;
use App\Models\Patient;
use App\Models\User;
use App\Models\VitalSign;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Converts between CNAS tables and FHIR R4 resources for the simulated EHR (SDD 7.5, FR-40, FR-41):
 * patients -> Patient, diagnosis findings -> Condition, medication findings -> MedicationStatement,
 * vital_signs -> Observation. Not connected to any hospital system (SDD D7, NFR-29).
 */
class FhirMapper
{
    public const SEARCH_TYPES = ['Condition', 'MedicationStatement', 'Observation'];

    public const MRN_SYSTEM = 'urn:cnas:mrn';

    private const ICD10 = 'http://hl7.org/fhir/sid/icd-10';

    private const LOINC = 'http://loinc.org';

    private const UCUM = 'http://unitsofmeasure.org';

    /** Every resource carries this tag, so no one mistakes demo data for a real record (NFR-29). */
    private const SIMULATED = ['system' => 'urn:cnas:tags', 'code' => 'SIMULATED', 'display' => 'Simulated EHR: not connected to a real hospital system'];

    /** CNAS vital sign type => [LOINC code, name, UCUM unit, how the note writes it] */
    public const VITALS = [
        'bp' => ['85354-9', 'Blood pressure', 'mm[Hg]', 'BP'],
        'hr' => ['8867-4', 'Heart rate', '/min', 'HR'],
        'temp' => ['8310-5', 'Body temperature', 'Cel', 'Temp'],
        'spo2' => ['59408-5', 'Oxygen saturation', '%', 'SpO2'],
        'rr' => ['9279-1', 'Respiratory rate', '/min', 'RR'],
        'glucose' => ['2339-0', 'Glucose', 'mg/dL', 'Glucose'],
    ];

    private const BP_PARTS = ['8480-6' => 'Systolic blood pressure', '8462-4' => 'Diastolic blood pressure'];

    public function __construct(private NoteAnalyzer $analyzer) {}

    // ---------------------------------------------------------------- export

    /** @return array<string, mixed> a FHIR Patient resource */
    public function patient(Patient $patient): array
    {
        return [
            'resourceType' => 'Patient',
            'id' => $patient->mrn,
            'meta' => ['tag' => [self::SIMULATED]],
            'identifier' => [['system' => self::MRN_SYSTEM, 'value' => $patient->mrn]],
            'active' => true,
            'name' => [['family' => $patient->last_name, 'given' => [$patient->first_name]]],
            'gender' => $patient->gender,
            'birthDate' => $patient->date_of_birth->toDateString(),
        ];
    }

    /** @return array<string, mixed> a searchset Bundle of one resource type for one patient */
    public function search(string $type, Patient $patient): array
    {
        $resources = match ($type) {
            'Condition' => $this->conditions($patient),
            'MedicationStatement' => $this->medicationStatements($patient),
            'Observation' => $this->observations($patient),
        };

        return [
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'meta' => ['tag' => [self::SIMULATED]],
            'total' => count($resources),
            'link' => [['relation' => 'self', 'url' => url("/api/fhir/$type?patient={$patient->mrn}")]],
            'entry' => array_map(fn ($r) => ['fullUrl' => url("/api/fhir/{$r['resourceType']}/{$r['id']}"), 'resource' => $r], $resources),
        ];
    }

    /** Diagnoses and past history from the patient's analysed notes, once per term. */
    public function conditions(Patient $patient): array
    {
        return $this->findings($patient, ['diagnosis', 'history'])
            ->filter(fn (ExtractedEntity $e) => $e->term === null || $e->term->category === 'diagnosis')
            ->unique(fn (ExtractedEntity $e) => $e->term_id ?? mb_strtolower($e->entity_text))
            ->map(fn (ExtractedEntity $e) => [
                'resourceType' => 'Condition',
                'id' => "{$patient->mrn}-condition-{$e->id}",
                'meta' => ['tag' => [self::SIMULATED]],
                'clinicalStatus' => ['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/condition-clinical', 'code' => 'active']]],
                'verificationStatus' => ['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/condition-ver-status', 'code' => $e->verified_by ? 'confirmed' : 'provisional']]],
                'category' => [['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/condition-category',
                    'code' => $e->category === 'history' ? 'problem-list-item' : 'encounter-diagnosis']]]],
                'code' => array_filter([
                    'coding' => $e->term?->icd10_code ? [['system' => self::ICD10, 'code' => $e->term->icd10_code, 'display' => $e->term->term]] : null,
                    'text' => $e->term->term ?? $e->entity_text,
                ]),
                'subject' => ['reference' => "Patient/{$patient->mrn}"],
                'recordedDate' => $e->note->created_at->toDateString(),
            ])->values()->all();
    }

    /** Medicines from the patient's analysed notes, once per term, preferring a mention with its dose. */
    public function medicationStatements(Patient $patient): array
    {
        return $this->findings($patient, ['medication', 'treatment_plan'])
            ->filter(fn (ExtractedEntity $e) => $e->term === null ? $e->category === 'medication' : $e->term->category === 'medication')
            ->sortByDesc(fn (ExtractedEntity $e) => $e->value !== null)
            ->unique(fn (ExtractedEntity $e) => $e->term_id ?? mb_strtolower($e->entity_text))
            ->sortBy('id')
            ->map(fn (ExtractedEntity $e) => [
                'resourceType' => 'MedicationStatement',
                'id' => "{$patient->mrn}-medication-{$e->id}",
                'meta' => ['tag' => [self::SIMULATED]],
                'status' => 'active',
                'medicationCodeableConcept' => ['text' => $e->term->term ?? $e->entity_text],
                'subject' => ['reference' => "Patient/{$patient->mrn}"],
                'effectiveDateTime' => $e->note->created_at->toDateString(),
                'dosage' => [['text' => self::dose($e) ?? 'Not stated in the note']],
            ])->values()->all();
    }

    /** Vital signs, newest first. */
    public function observations(Patient $patient): array
    {
        return $patient->vitalSigns()->orderByDesc('recorded_at')->orderByDesc('id')->get()
            ->map(function (VitalSign $v) use ($patient) {
                [$loinc, $name, $unit] = self::VITALS[$v->type];
                $resource = [
                    'resourceType' => 'Observation',
                    'id' => "{$patient->mrn}-observation-{$v->id}",
                    'meta' => ['tag' => [self::SIMULATED]],
                    'status' => 'final',
                    'category' => [['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/observation-category', 'code' => 'vital-signs']]]],
                    'code' => ['coding' => [['system' => self::LOINC, 'code' => $loinc, 'display' => $name]], 'text' => $name],
                    'subject' => ['reference' => "Patient/{$patient->mrn}"],
                    'effectiveDateTime' => $v->recorded_at->toIso8601String(),
                ];

                if ($v->type === 'bp') {
                    $values = array_map('intval', explode('/', $v->value));
                    $resource['component'] = array_map(fn ($code, $value) => [
                        'code' => ['coding' => [['system' => self::LOINC, 'code' => $code, 'display' => self::BP_PARTS[$code]]]],
                        'valueQuantity' => self::quantity($value, 'mmHg', 'mm[Hg]'),
                    ], array_keys(self::BP_PARTS), $values);
                } elseif ($v->type === 'temp') {
                    // Notes may give °F; FHIR readers expect one unit, so convert to °C
                    $celsius = str_contains($v->unit, 'F') ? round(((float) $v->value - 32) * 5 / 9, 1) : (float) $v->value;
                    $resource['valueQuantity'] = self::quantity($celsius, '°C', 'Cel');
                } else {
                    $resource['valueQuantity'] = self::quantity((float) $v->value, $v->unit, $unit);
                }

                if ($v->is_abnormal) {
                    $resource['interpretation'] = [['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/v3-ObservationInterpretation', 'code' => 'A', 'display' => 'Abnormal']]]];
                }

                return $resource;
            })->all();
    }

    // ---------------------------------------------------------------- import

    /**
     * Import a Bundle: create or update its patients; their conditions, medicines and vital signs become
     * one note per patient, written by $author and analysed like any other note.
     *
     * @return array{patients: array<string, string>, notes: list<int>, entries: list<array<string, mixed>>, counts: array<string, int>}
     *
     * @throws ValidationException with FHIR-style messages when the bundle cannot be read
     */
    public function import(array $bundle, User $author): array
    {
        if (($bundle['resourceType'] ?? null) !== 'Bundle' || ! is_array($bundle['entry'] ?? null)) {
            throw ValidationException::withMessages(['bundle' => 'Send a FHIR Bundle with an "entry" list.']);
        }

        $resources = collect($bundle['entry'])->map(fn ($entry, $i) => [$i, $entry['resource'] ?? null, $entry['fullUrl'] ?? null]);
        $errors = [];
        $counts = ['Patient' => 0, 'Condition' => 0, 'MedicationStatement' => 0, 'Observation' => 0, 'skipped' => 0];

        // 1. Read the patients, so the other resources can point at them
        $patients = [];          // reference => attributes
        foreach ($resources as [$i, $resource, $fullUrl]) {
            if (($resource['resourceType'] ?? null) !== 'Patient') {
                continue;
            }
            $attributes = $this->patientAttributes($resource, $i, $errors);
            foreach (array_filter([$fullUrl, isset($resource['id']) ? "Patient/{$resource['id']}" : null, isset($attributes['mrn']) ? "Patient/{$attributes['mrn']}" : null]) as $ref) {
                $patients[$ref] = $attributes;
            }
            $patients["#$i"] = $attributes;
        }

        // 2. Group the clinical resources under their patient
        $lines = [];             // patient key => ['history' => [...], 'medications' => [...], 'vitals' => [...]]
        foreach ($resources as [$i, $resource, $fullUrl]) {
            $type = $resource['resourceType'] ?? null;
            if ($type === 'Patient') {
                continue;
            }
            if (! in_array($type, self::SEARCH_TYPES, true)) {
                $counts['skipped']++;

                continue;
            }
            $ref = $resource['subject']['reference'] ?? null;
            $key = $this->patientKey($ref, $patients);
            if ($key === null) {
                $errors[] = "Entry $i ($type) points at \"$ref\", which is not a patient in this bundle or in CNAS.";

                continue;
            }
            $line = match ($type) {
                'Condition' => $this->conditionLine($resource),
                'MedicationStatement' => $this->medicationLine($resource),
                'Observation' => $this->observationLine($resource),
            };
            if ($line === null) {
                $errors[] = "Entry $i ($type) has no name or value CNAS can read.";

                continue;
            }
            $lines[$key][['Condition' => 'history', 'MedicationStatement' => 'medications', 'Observation' => 'vitals'][$type]][] = $line;
            $counts[$type]++;
        }

        if ($errors) {
            throw ValidationException::withMessages(['bundle' => $errors]);
        }

        // 3. Save everything, or nothing
        $result = ['patients' => [], 'notes' => [], 'entries' => []];
        $saved = [];
        DB::transaction(function () use ($patients, $lines, $author, &$result, &$saved, &$counts) {
            foreach ($patients as $ref => $attributes) {
                $key = $attributes['_key'];
                if (isset($saved[$key])) {
                    continue;
                }
                $patient = isset($attributes['mrn']) ? Patient::where('mrn', $attributes['mrn'])->first() : null;
                $data = Arr::except($attributes, ['_key', 'mrn']);
                if ($patient) {
                    $patient->update($data);
                    $status = 'updated';
                } else {
                    $patient = Patient::create($data + ['mrn' => $attributes['mrn'] ?? Patient::newMrn(), 'created_by' => $author->id]);
                    $status = 'created';
                }
                $saved[$key] = $patient;
                $counts['Patient']++;
                $result['patients'][$patient->mrn] = $status;
                $result['entries'][] = ['response' => ['status' => $status === 'created' ? '201 Created' : '200 OK', 'location' => "Patient/{$patient->mrn}"]];
            }

            foreach ($lines as $key => $sections) {
                $patient = $saved[$key] ?? Patient::where('mrn', substr($key, 4))->firstOrFail();
                $note = ClinicalNote::create([
                    'patient_id' => $patient->id,
                    'author_id' => $author->id,
                    'note_type' => 'progress',
                    'raw_text' => self::noteText($sections),
                ]);
                $this->analyzer->analyze($note->load('patient.allergies'));
                $result['notes'][] = $note->id;
                $result['entries'][] = ['response' => ['status' => '201 Created', 'location' => "ClinicalNote/{$note->id}"]];
            }
        });
        $result['counts'] = $counts;

        return $result;
    }

    /** @return array<string, mixed> */
    private function patientAttributes(array $resource, int $i, array &$errors): array
    {
        $mrn = collect($resource['identifier'] ?? [])->firstWhere('system', self::MRN_SYSTEM)['value'] ?? null;
        $name = $resource['name'][0] ?? [];
        $attributes = [
            '_key' => $mrn ? "mrn:$mrn" : "new:$i",
            'mrn' => $mrn,
            'first_name' => trim((string) ($name['given'][0] ?? '')),
            'last_name' => trim((string) ($name['family'] ?? '')),
            'gender' => $resource['gender'] ?? null,
            'date_of_birth' => $resource['birthDate'] ?? null,
        ];

        $exists = $mrn && Patient::where('mrn', $mrn)->exists();
        if ($mrn !== null && ! preg_match('/^\d{6,10}$/', (string) $mrn)) {
            $errors[] = "Entry $i (Patient): the MRN must be 6 to 10 digits.";
        }
        if (! $exists && ($attributes['first_name'] === '' || $attributes['last_name'] === '')) {
            $errors[] = "Entry $i (Patient): a new patient needs a given and a family name.";
        }
        if (! in_array($attributes['gender'], ['male', 'female'], true) && ($attributes['gender'] !== null || ! $exists)) {
            $errors[] = "Entry $i (Patient): gender must be \"male\" or \"female\".";
        }
        $birth = $attributes['date_of_birth'] ? rescue(fn () => Carbon::createFromFormat('!Y-m-d', $attributes['date_of_birth']), null, false) : null;
        if (($attributes['date_of_birth'] !== null || ! $exists) && (! $birth || $birth->isFuture())) {
            $errors[] = "Entry $i (Patient): birthDate must be a past date like 1970-05-31.";
        }

        // When updating, only change what the bundle sends
        return array_filter($attributes, fn ($v) => $v !== null && $v !== '');
    }

    private function patientKey(?string $ref, array $patients): ?string
    {
        if ($ref === null) {
            return null;
        }
        if (isset($patients[$ref])) {
            return $patients[$ref]['_key'];
        }
        $mrn = str_starts_with($ref, 'Patient/') ? substr($ref, 8) : null;

        return $mrn && Patient::where('mrn', $mrn)->exists() ? "mrn:$mrn" : null;
    }

    private function conditionLine(array $r): ?string
    {
        $text = $r['code']['text'] ?? $r['code']['coding'][0]['display'] ?? null;
        $icd = collect($r['code']['coding'] ?? [])->firstWhere('system', self::ICD10)['code'] ?? null;

        return $text ? trim($text).($icd ? " ($icd)" : '') : null;
    }

    private function medicationLine(array $r): ?string
    {
        $text = $r['medicationCodeableConcept']['text'] ?? $r['medicationCodeableConcept']['coding'][0]['display'] ?? null;
        $dose = $r['dosage'][0]['text'] ?? null;

        return $text ? trim($text.' '.($dose && ! str_contains($dose, 'Not stated') ? $dose : '')) : null;
    }

    private function observationLine(array $r): ?string
    {
        $codes = collect($r['code']['coding'] ?? [])->pluck('code')->all();
        $type = collect(self::VITALS)->search(fn ($v) => in_array($v[0], $codes, true));
        if ($type === false && in_array('8480-6', $codes, true)) {
            $type = 'bp';
        }
        if ($type === false) {
            return null;
        }
        [, , , $label] = self::VITALS[$type];

        if ($type === 'bp') {
            $parts = collect($r['component'] ?? [])->mapWithKeys(fn ($c) => [$c['code']['coding'][0]['code'] ?? '' => $c['valueQuantity']['value'] ?? null]);
            $sys = $parts['8480-6'] ?? null;
            $dia = $parts['8462-4'] ?? null;

            return is_numeric($sys) && is_numeric($dia) ? sprintf('%s %d/%d mmHg', $label, $sys, $dia) : null;
        }

        $value = $r['valueQuantity']['value'] ?? null;
        if (! is_numeric($value)) {
            return null;
        }
        $unit = $r['valueQuantity']['unit'] ?? '';

        return match ($type) {
            'temp' => sprintf('%s %s %s', $label, $value + 0, str_contains($unit, 'F') ? 'F' : 'C'),
            'spo2' => sprintf('%s %d%%', $label, $value),
            'glucose' => sprintf('%s %d mg/dL', $label, $value),
            default => sprintf('%s %d', $label, $value),
        };
    }

    /** The text of the note an import becomes, with headings the analysis engine knows. */
    public static function noteText(array $sections): string
    {
        $text = "Imported from the simulated EHR (FHIR bundle). Not connected to a real hospital system.\n";
        foreach (['history' => 'PAST MEDICAL HISTORY', 'medications' => 'MEDICATIONS', 'vitals' => 'VITAL SIGNS'] as $key => $heading) {
            if (! empty($sections[$key])) {
                $text .= "\n$heading:\n".implode("\n", $sections[$key])."\n";
            }
        }

        return $text;
    }

    // ---------------------------------------------------------------- helpers

    /** Findings that describe this patient (not negated, not a relative's) from analysed notes. */
    private function findings(Patient $patient, array $categories): Collection
    {
        return ExtractedEntity::query()
            ->with(['term', 'note'])
            ->whereIn('category', $categories)
            ->where('is_negated', false)
            ->whereHas('note', fn ($q) => $q->where('patient_id', $patient->id)->whereIn('status', [ClinicalNote::STATUS_ANALYZED, ClinicalNote::STATUS_REVIEWED]))
            ->orderBy('id')
            ->get();
    }

    public static function dose(ExtractedEntity $e): ?string
    {
        $dose = trim(implode(' ', array_filter([$e->value, $e->unit, $e->frequency])));

        return $dose === '' ? null : $dose;
    }

    private static function quantity(float|int $value, string $unit, string $code): array
    {
        return ['value' => $value, 'unit' => $unit, 'system' => self::UCUM, 'code' => $code];
    }

    /** A sample bundle for the Mock EHR page: one new fictional patient with two of each resource. */
    public static function sampleBundle(): array
    {
        $patient = 'urn:uuid:7c1e7d1a-cnas-demo-0001';
        $subject = ['reference' => $patient];

        return [
            'resourceType' => 'Bundle',
            'type' => 'collection',
            'entry' => [
                ['fullUrl' => $patient, 'resource' => [
                    'resourceType' => 'Patient',
                    'name' => [['family' => 'Farouk', 'given' => ['Nadia']]],
                    'gender' => 'female',
                    'birthDate' => '1968-04-02',
                ]],
                ['resource' => ['resourceType' => 'Condition', 'subject' => $subject,
                    'code' => ['coding' => [['system' => self::ICD10, 'code' => 'I10']], 'text' => 'Hypertension']]],
                ['resource' => ['resourceType' => 'Condition', 'subject' => $subject,
                    'code' => ['coding' => [['system' => self::ICD10, 'code' => 'E11.9']], 'text' => 'Type 2 diabetes mellitus']]],
                ['resource' => ['resourceType' => 'MedicationStatement', 'subject' => $subject, 'status' => 'active',
                    'medicationCodeableConcept' => ['text' => 'Metformin'], 'dosage' => [['text' => '500 mg twice daily']]]],
                ['resource' => ['resourceType' => 'MedicationStatement', 'subject' => $subject, 'status' => 'active',
                    'medicationCodeableConcept' => ['text' => 'Amlodipine'], 'dosage' => [['text' => '5 mg daily']]]],
                ['resource' => ['resourceType' => 'Observation', 'subject' => $subject, 'status' => 'final',
                    'code' => ['coding' => [['system' => self::LOINC, 'code' => '85354-9']]],
                    'component' => [
                        ['code' => ['coding' => [['system' => self::LOINC, 'code' => '8480-6']]], 'valueQuantity' => ['value' => 150, 'unit' => 'mmHg']],
                        ['code' => ['coding' => [['system' => self::LOINC, 'code' => '8462-4']]], 'valueQuantity' => ['value' => 95, 'unit' => 'mmHg']],
                    ]]],
                ['resource' => ['resourceType' => 'Observation', 'subject' => $subject, 'status' => 'final',
                    'code' => ['coding' => [['system' => self::LOINC, 'code' => '8867-4']]], 'valueQuantity' => ['value' => 84, 'unit' => '/min']]],
            ],
        ];
    }
}
