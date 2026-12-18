<?php

namespace Tests\Unit\Analysis;

use App\Analysis\NoteAnalyzer;
use App\Analysis\SummaryGenerator;
use App\Models\ClinicalNote;
use App\Models\Patient;
use App\Models\User;

/** SDD 5.2: NoteAnalyzer saves the results, replaces them on re-analysis and marks failures (FR-18, FR-19, NFR-21). */
class NoteAnalyzerTest extends AnalysisTestCase
{
    private function note(string $text = self::WORKED_EXAMPLE): ClinicalNote
    {
        return ClinicalNote::create([
            'patient_id' => Patient::factory()->create()->id,
            'author_id' => User::factory()->create()->id,
            'note_type' => 'progress',
            'raw_text' => $text,
        ]);
    }

    public function test_results_are_saved_and_the_note_becomes_analysed(): void
    {
        $note = $this->note();

        $result = app(NoteAnalyzer::class)->analyze($note);

        $note->refresh();
        $this->assertSame(ClinicalNote::STATUS_ANALYZED, $note->status);
        $this->assertNotNull($note->analysis_ms);
        $this->assertSame($result->summary, $note->summary);
        $this->assertSame(count($result->entities), $note->entities()->count());
        $this->assertSame(2, $note->vitalSigns()->count());
        $this->assertSame(2, $note->alerts()->count());
        $this->assertSame('HTN', substr($note->raw_text, $note->entities()->where('entity_text', 'HTN')->value('start_pos'), 3));
    }

    public function test_analysing_again_replaces_the_results_and_keeps_acknowledgements(): void
    {
        $note = $this->note();
        $analyzer = app(NoteAnalyzer::class);
        $analyzer->analyze($note);
        $doctor = User::factory()->create();
        $note->alerts()->where('alert_type', 'critical_term')->update(['acknowledged_by' => $doctor->id, 'acknowledged_at' => now()]);

        $analyzer->analyze($note->fresh());

        $this->assertSame(2, $note->alerts()->count(), 'no duplicates');
        $this->assertSame($doctor->id, $note->alerts()->where('alert_type', 'critical_term')->value('acknowledged_by'));
    }

    public function test_a_failure_keeps_the_note_and_marks_it_failed(): void
    {
        $note = $this->note();
        $this->mock(SummaryGenerator::class)->shouldReceive('generate')->andThrow(new \RuntimeException('boom'));

        try {
            app(NoteAnalyzer::class)->analyze($note);
            $this->fail('the exception is passed on');
        } catch (\RuntimeException) {
        }

        $this->assertSame(ClinicalNote::STATUS_FAILED, $note->fresh()->status);
        $this->assertSame(0, $note->entities()->count(), 'nothing half-saved');
    }

    public function test_a_typed_note_of_1000_words_is_analysed_in_under_two_seconds(): void
    {
        $note = $this->note(str_repeat(self::WORKED_EXAMPLE.' ', 45));   // about 1,000 words

        app(NoteAnalyzer::class)->analyze($note);

        $this->assertLessThan(2000, $note->fresh()->analysis_ms, 'NFR-13');
    }
}
