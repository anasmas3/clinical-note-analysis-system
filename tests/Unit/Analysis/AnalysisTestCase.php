<?php

namespace Tests\Unit\Analysis;

use App\Analysis\NoteAnalyzer;
use App\Models\ClinicalNote;
use App\Models\Patient;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Base for the analysis engine's unit tests (NFR-25): the demo dictionary
 * and the default settings, which the rules read.
 */
abstract class AnalysisTestCase extends TestCase
{
    use RefreshDatabase;

    /** The SDD's worked example (5.4). */
    public const WORKED_EXAMPLE = 'Pt c/o chest pain x2 days. Denies fever. BP 165/100, HR 92. Hx of HTN, on amlodipine 5mg daily. Allergic to penicillin.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, DictionarySeeder::class]);
    }

    /** Runs the pipeline without saving: [entities, vitals, alerts, summary]. */
    protected function analyse(string $text, array $allergies = []): array
    {
        $patient = Patient::factory()->create();
        foreach ($allergies as $substance) {
            $patient->allergies()->create(['substance' => $substance, 'severity' => 'severe']);
        }
        $note = new ClinicalNote(['raw_text' => $text]);
        $note->setRelation('patient', $patient->load('allergies'));

        return app(NoteAnalyzer::class)->run($note);
    }

    /** The finding whose text is $text (first one), or null. */
    protected function finding(array $entities, string $text): ?array
    {
        foreach ($entities as $entity) {
            if (strcasecmp($entity['entity_text'], $text) === 0) {
                return $entity;
            }
        }

        return null;
    }
}
