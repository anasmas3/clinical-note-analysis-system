<?php

namespace App\Analysis;

use App\Models\Alert;
use App\Models\ClinicalNote;
use App\Services\AuditLogger;
use App\Services\MlEntityClient;
use App\Services\SettingsService;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * SDD 5.1-5.2: runs the whole pipeline on one note and saves the results.
 *
 *   1 SectionDetector       5 MedicationParser    9 SummaryGenerator
 *   2 TextPreprocessor      6 VitalSignParser
 *   3 AbbreviationExpander  7 NegationDetector    (+ MlEntityClient when on, FR-29)
 *   4 EntityExtractor       8 AlertEngine
 *
 * The note is saved before this runs (FR-19). Analysing again replaces the
 * previous findings, vitals and alerts in one transaction (NFR-21); an alert
 * with the same message keeps its acknowledgement. On an exception the note is
 * marked "failed" and kept, and the exception is passed on.
 */
class NoteAnalyzer
{
    public function __construct(
        private SectionDetector $sectionDetector,
        private TextPreprocessor $preprocessor,
        private AbbreviationExpander $expander,
        private EntityExtractor $extractor,
        private MedicationParser $medicationParser,
        private VitalSignParser $vitalSignParser,
        private NegationDetector $negationDetector,
        private AlertEngine $alertEngine,
        private SummaryGenerator $summaryGenerator,
        private MlEntityClient $mlClient,
        private SettingsService $settings,
        private AuditLogger $audit,
        private Dictionary $dictionary,
    ) {}

    public function analyze(ClinicalNote $note): AnalysisResult
    {
        $started = hrtime(true);

        try {
            [$entities, $vitals, $alerts, $summary] = $this->run($note);
            $ms = (int) round((hrtime(true) - $started) / 1e6);
            $this->save($note, $entities, $vitals, $alerts, $summary, $ms);
            $this->audit->log('analyze', $note);   // counted as an analysis on the Analytics page (FR-11)
        } catch (Throwable $e) {
            $note->forceFill(['status' => ClinicalNote::STATUS_FAILED])->save();
            throw $e;
        }

        return new AnalysisResult($entities, $vitals, $alerts, $summary, $ms);
    }

    /** The pipeline without saving anything: also used by the unit tests. */
    public function run(ClinicalNote $note): array
    {
        $text = $note->raw_text;
        $this->dictionary->fresh();   // pick up terms added since the last analysis (FR-35)

        // 1-4: sections, sentences, abbreviations, dictionary matches
        $sections = $this->sectionDetector->detect($text);
        $sentences = $this->preprocessor->sentences($text);
        $entities = [];
        foreach ($sentences as $i => $sentence) {
            $sentences[$i]['tokens'] = $this->expander->expand($sentence['tokens']);
            array_push($entities, ...$this->extractor->extract($sentences[$i]['tokens']));
        }

        foreach ($entities as $i => $entity) {
            $section = SectionDetector::at($sections, $entity['start_pos']);
            $entities[$i]['section'] = $section['section'];
            $entities[$i]['context'] = FindingContext::of($text, $sections, $entity['start_pos']);
            $entities[$i]['entity_text'] = substr($text, $entity['start_pos'], $entity['end_pos'] - $entity['start_pos']);
            $entities[$i]['category'] = $this->category($entities[$i]);
        }

        // 5: dose, unit and frequency for each drug
        $medications = $this->medicationParser->parse($text, array_values(array_filter($entities, fn ($e) => $e['term_category'] === 'medication')));
        foreach ($medications as $medication) {
            foreach ($entities as $i => $entity) {
                if ($entity['start_pos'] === $medication['start_pos']) {
                    $entities[$i] = $medication;
                }
            }
        }

        // 6: vital signs, also shown as findings so they are highlighted
        $vitals = $this->vitalSignParser->parse($text);
        foreach ($vitals as $vital) {
            $entities[] = [
                'term_id' => null, 'term' => $vital['entity_text'], 'term_category' => 'vital', 'category' => 'vital',
                'icd10' => null, 'is_critical' => false, 'is_negated' => false, 'source' => 'rules', 'confidence' => 1,
                'start_pos' => $vital['start_pos'], 'end_pos' => $vital['end_pos'], 'entity_text' => $vital['entity_text'],
                'value' => $vital['value'], 'unit' => $vital['unit'], 'frequency' => null,
                'section' => SectionDetector::at($sections, $vital['start_pos'])['section'],
                'context' => null,
            ];
        }
        usort($entities, fn ($a, $b) => $a['start_pos'] <=> $b['start_pos']);

        // 7: negation; a relative's condition is stored as "not about the patient" too
        $entities = $this->negationDetector->apply($sentences, $entities);
        foreach ($entities as $i => $entity) {
            if ($entity['context'] === 'family') {
                $entities[$i]['is_negated'] = true;
            }
        }

        // Optional ML step (FR-29): its findings are kept apart, source "ml"
        if ((int) $this->settings->get('ml_enabled') === 1) {
            foreach ($this->mlClient->entities($text) as $found) {
                $entities[] = [
                    'term_id' => null, 'term' => $found['text'], 'term_category' => null,
                    'category' => $found['label'] === 'CHEMICAL' ? 'medication' : 'diagnosis',
                    'icd10' => null, 'is_critical' => false, 'is_negated' => false, 'source' => 'ml',
                    'confidence' => round($found['score'], 3), 'start_pos' => $found['start'], 'end_pos' => $found['end'],
                    'entity_text' => $found['text'], 'value' => null, 'unit' => null, 'frequency' => null,
                    'section' => SectionDetector::at($sections, $found['start'])['section'], 'context' => null,
                ];
            }
        }

        // 8-9: alerts and summary use the rule-based findings
        $rules = array_values(array_filter($entities, fn ($e) => $e['source'] === 'rules' && $e['category'] !== 'vital'));
        $alerts = $this->alertEngine->evaluate($note->patient, $rules, $vitals);
        $summary = $this->summaryGenerator->generate($rules, $vitals, $sections);

        return [$entities, $vitals, $alerts, $summary];
    }

    /** FR-25: drugs and procedures in the Plan are plan entries; diagnoses in the History are history. */
    private function category(array $entity): string
    {
        if ($entity['context'] === null) {
            if ($entity['section'] === 'plan' && in_array($entity['term_category'], ['medication', 'procedure'], true)) {
                return 'treatment_plan';
            }
            if ($entity['section'] === 'history' && $entity['term_category'] === 'diagnosis') {
                return 'history';
            }
        }

        return $entity['term_category'];
    }

    private function save(ClinicalNote $note, array $entities, array $vitals, array $alerts, string $summary, int $ms): void
    {
        DB::transaction(function () use ($note, $entities, $vitals, $alerts, $summary, $ms) {
            $acknowledged = $note->alerts()->whereNotNull('acknowledged_at')->get()->keyBy('message');

            $note->entities()->delete();
            $note->vitalSigns()->delete();
            $note->alerts()->delete();

            $now = now();
            $note->entities()->insert(array_map(fn ($e) => [
                'note_id' => $note->id,
                'term_id' => $e['term_id'],
                'source' => $e['source'],
                'entity_text' => mb_strimwidth($e['entity_text'], 0, 150),
                'category' => $e['category'],
                'section' => $e['section'],
                'start_pos' => $e['start_pos'],
                'end_pos' => $e['end_pos'],
                'is_negated' => $e['is_negated'],
                'value' => $e['value'] ?? null,
                'unit' => $e['unit'] ?? null,
                'frequency' => $e['frequency'] ?? null,
                'confidence' => $e['confidence'],
                'created_at' => $now,
            ], $entities));

            // A reading repeated in the same note (e.g. in the exam and again in the assessment) is one measurement
            foreach (collect($vitals)->unique(fn ($v) => $v['type'].' '.$v['value'].' '.$v['unit']) as $vital) {
                $note->vitalSigns()->create([
                    'patient_id' => $note->patient_id,
                    'type' => $vital['type'],
                    'value' => $vital['value'],
                    'unit' => $vital['unit'],
                    'is_abnormal' => $vital['is_abnormal'],
                    'recorded_by' => $note->author_id,
                    'recorded_at' => $note->created_at ?? $now,
                ]);
            }

            foreach ($alerts as $alert) {
                $previous = $acknowledged->get($alert['message']);
                $note->alerts()->create($alert + [
                    'patient_id' => $note->patient_id,
                    'acknowledged_by' => $previous?->acknowledged_by,
                    'acknowledged_at' => $previous?->acknowledged_at,
                ]);
            }

            $note->forceFill([
                'summary' => $summary,
                'status' => ClinicalNote::STATUS_ANALYZED,
                'analysis_ms' => $ms,
            ])->save();
        });
    }
}
