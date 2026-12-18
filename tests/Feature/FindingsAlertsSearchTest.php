<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\ClinicalNote;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-31 findings, FR-32 alerts and FR-36 search. */
class FindingsAlertsSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private ClinicalNote $note;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, DictionarySeeder::class]);
        $this->doctor = User::factory()->create();
        $patient = Patient::factory()->create(['first_name' => 'Daniel', 'last_name' => 'Hughes', 'mrn' => '240891']);

        $this->actingAs($this->doctor)->post('/notes', [
            'patient_id' => $patient->id, 'note_type' => 'progress', 'input' => 'typed',
            'raw_text' => 'Pt c/o chest pain x2 days. Denies fever. BP 165/100. Hx of HTN, on amlodipine 5mg daily. Reports tiredness.',
        ]);
        $this->note = ClinicalNote::sole();
    }

    public function test_the_doctor_confirms_edits_removes_and_adds_findings(): void
    {
        $amlodipine = $this->note->entities()->where('entity_text', 'amlodipine')->sole();
        $fever = $this->note->entities()->where('entity_text', 'fever')->sole();

        $this->post(route('findings.confirm', $amlodipine));
        $this->assertSame($this->doctor->id, $amlodipine->fresh()->verified_by);

        $this->patch(route('findings.update', $amlodipine), ['category' => 'medication', 'value' => '10', 'unit' => 'mg', 'frequency' => 'daily']);
        $this->assertSame('10', $amlodipine->fresh()->value);

        $this->delete(route('findings.destroy', $fever));
        $this->assertModelMissing($fever);

        $this->post(route('findings.store', $this->note), ['entity_text' => 'tiredness', 'category' => 'symptom'])->assertSessionHasNoErrors();
        $added = $this->note->entities()->where('entity_text', 'tiredness')->sole();
        $this->assertSame('tiredness', substr($this->note->raw_text, $added->start_pos, $added->end_pos - $added->start_pos));

        $this->post(route('findings.store', $this->note), ['entity_text' => 'not in the note', 'category' => 'symptom'])
            ->assertSessionHasErrors('entity_text');
    }

    public function test_saving_the_review_marks_the_note_reviewed_and_a_later_change_reopens_it(): void
    {
        $this->post(route('notes.review.save', $this->note));
        $this->assertSame(ClinicalNote::STATUS_REVIEWED, $this->note->fresh()->status);

        $this->post(route('findings.confirm', $this->note->entities()->first()));
        $this->assertSame(ClinicalNote::STATUS_ANALYZED, $this->note->fresh()->status);
    }

    public function test_nurses_cannot_change_findings(): void
    {
        $nurse = User::factory()->nurse()->create();
        $finding = $this->note->entities()->first();

        $this->actingAs($nurse)->post(route('findings.confirm', $finding))->assertForbidden();
        $this->actingAs($nurse)->delete(route('findings.destroy', $finding))->assertForbidden();
        $this->actingAs($nurse)->get('/alerts')->assertForbidden();
    }

    public function test_alerts_are_listed_by_severity_and_acknowledged_with_who_and_when(): void
    {
        $this->get('/alerts')->assertOk()->assertSeeInOrder(['Critical symptom: chest pain', 'High blood pressure 165/100']);

        $alert = Alert::where('alert_type', 'high_bp')->sole();
        $this->post(route('alerts.acknowledge', $alert));

        $alert->refresh();
        $this->assertSame($this->doctor->id, $alert->acknowledged_by);
        $this->assertNotNull($alert->acknowledged_at);
        $this->get('/alerts')->assertSee('Alert acknowledged: High blood pressure 165/100.')->assertSee('1 alert</span>', false);
        $this->get('/alerts?show=acknowledged')->assertSee('High blood pressure 165/100')->assertSee($this->doctor->full_name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'acknowledge', 'record_id' => $alert->id]);
    }

    public function test_search_by_keyword_patient_finding_and_category(): void
    {
        $other = Patient::factory()->create(['first_name' => 'Sara', 'last_name' => 'Nabil']);
        $this->post('/notes', ['patient_id' => $other->id, 'note_type' => 'progress', 'input' => 'typed', 'raw_text' => 'Denies chest pain. Cough for 3 days.']);

        $this->get('/search?q=amlodipine')->assertSee('Daniel Hughes')->assertDontSee('Sara Nabil');
        $this->get('/search?patient=nabil')->assertSee('Sara Nabil')->assertDontSee('Daniel Hughes');
        $this->get('/search?finding=chest+pain')->assertSee('Daniel Hughes')->assertDontSee('Sara Nabil', 'a negated finding does not match');
        $this->get('/search?category=medication')->assertSee('Daniel Hughes')->assertDontSee('Sara Nabil');
        $this->get('/search')->assertOk()->assertDontSee('Results');
    }

    public function test_the_clinical_dashboard_shows_real_figures(): void
    {
        $this->get('/dashboard')->assertOk()
            ->assertSee('Your notes analysed')
            ->assertSee('Daniel Hughes, progress note');
    }
}
