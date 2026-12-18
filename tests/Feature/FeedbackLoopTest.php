<?php

namespace Tests\Feature;

use App\Models\AnalysisFeedback;
use App\Models\ClinicalNote;
use App\Models\MedicalTerm;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-33 observations, FR-34 ratings and FR-35 the feedback and dictionary loop. */
class FeedbackLoopTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private User $admin;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, DictionarySeeder::class]);
        $this->doctor = User::factory()->create();
        $this->admin = User::factory()->admin()->create();
        $this->patient = Patient::factory()->create();
    }

    private function note(string $text, ?User $author = null): ClinicalNote
    {
        $this->actingAs($author ?? $this->doctor)->post('/notes', [
            'patient_id' => $this->patient->id, 'note_type' => 'progress', 'input' => 'typed', 'raw_text' => $text,
        ]);

        return ClinicalNote::latest('id')->firstOrFail();
    }

    public function test_a_reported_term_is_found_in_the_next_note_analysed(): void
    {
        // Step 4 is done when this works (build plan).
        $first = $this->note('Wheezing at night. Uses Salbutamol inhaler twice daily.');
        $this->assertFalse($first->entities()->where('entity_text', 'Salbutamol')->exists(), 'the demo dictionary leaves salbutamol out');

        // The doctor adds the missed word on the review page, and it shows on Feedback review
        $this->actingAs($this->doctor)->post(route('findings.store', $first), ['entity_text' => 'Salbutamol', 'category' => 'medication']);
        $this->actingAs($this->admin)->get('/admin/feedback')->assertOk()->assertSee('salbutamol')->assertSee('Added 1 time in 1 note');

        // The admin adds it to the dictionary
        $this->actingAs($this->admin)->post('/admin/feedback/dictionary', [
            'text' => 'salbutamol', 'as' => 'term', 'category' => 'medication', 'icd10_code' => '',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medical_terms', ['term' => 'salbutamol', 'category' => 'medication']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'dictionary_add', 'table_name' => 'medical_terms']);
        $this->actingAs($this->admin)->get('/admin/feedback')->assertSee('No missed words yet');

        // The next note finds it, with its dose
        $next = $this->note('Start salbutamol 100 mcg every 4 hours as needed.');
        $found = $next->entities()->where('entity_text', 'salbutamol')->sole();
        $this->assertSame('medication', $found->term->category);
        $this->assertSame(['100', 'mcg'], [$found->value, $found->unit]);
    }

    public function test_a_missed_word_can_become_another_name_for_a_known_term(): void
    {
        $this->actingAs($this->admin)->post('/admin/feedback/dictionary', ['text' => 'Panadol', 'as' => 'synonym', 'of_term' => 'acetaminophen'])
            ->assertSessionHasNoErrors();

        $note = $this->note('Took Panadol 500 mg for the headache.');

        $this->assertSame('acetaminophen', $note->entities()->where('entity_text', 'Panadol')->sole()->term->term);
    }

    public function test_dictionary_additions_are_checked(): void
    {
        $this->actingAs($this->admin)->post('/admin/feedback/dictionary', ['text' => 'HTN', 'as' => 'term', 'category' => 'diagnosis'])
            ->assertSessionHasErrors(['text' => '"HTN" is already in the dictionary, as hypertension.']);
        $this->actingAs($this->admin)->post('/admin/feedback/dictionary', ['text' => 'Panadol', 'as' => 'synonym', 'of_term' => 'no such term'])
            ->assertSessionHasErrors('of_term');
        $this->actingAs($this->admin)->post('/admin/feedback/dictionary', ['text' => 'salbutamol', 'as' => 'term', 'category' => 'medication', 'icd10_code' => 'bad'])
            ->assertSessionHasErrors(['icd10_code' => 'Write the ICD-10 code like I10 or E11.9.']);
        $this->actingAs($this->doctor)->post('/admin/feedback/dictionary', ['text' => 'x', 'as' => 'term', 'category' => 'symptom'])->assertForbidden();
    }

    public function test_one_rating_per_user_per_note_which_the_user_can_change(): void
    {
        $note = $this->note('Pt c/o chest pain.');
        $nurse = User::factory()->nurse()->create();

        $this->actingAs($nurse)->post(route('notes.rate', $note), ['accuracy_rating' => 2, 'usefulness_rating' => 3, 'comment' => 'Missed the dose'])
            ->assertRedirect(route('notes.review', $note).'#rating');
        $this->actingAs($nurse)->post(route('notes.rate', $note), ['accuracy_rating' => 4, 'usefulness_rating' => 5]);

        $rating = AnalysisFeedback::sole();
        $this->assertSame([4, 5, null], [$rating->accuracy_rating, $rating->usefulness_rating, $rating->comment]);
        $this->actingAs($nurse)->get(route('notes.review', $note))->assertSee('Update my rating')->assertSee('accuracy 4.0');

        $this->actingAs($nurse)->post(route('notes.rate', $note), ['accuracy_rating' => 6, 'usefulness_rating' => 0])
            ->assertSessionHasErrors(['accuracy_rating', 'usefulness_rating']);
    }

    public function test_low_ratings_are_listed_for_the_admin(): void
    {
        $note = $this->note('Pt c/o chest pain.');
        $this->actingAs($this->doctor)->post(route('notes.rate', $note), ['accuracy_rating' => 1, 'usefulness_rating' => 4, 'comment' => 'Missed the inhaler']);

        $this->actingAs($this->admin)->get('/admin/feedback')->assertOk()
            ->assertSee('Missed the inhaler')
            ->assertSee('Accuracy 1, usefulness 4 out of 5.');
    }

    public function test_doctors_add_observations_that_show_on_the_patient_timeline(): void
    {
        $note = $this->note('Pt c/o chest pain. Hx of HTN, on amlodipine 5mg daily.');
        $nurse = User::factory()->nurse()->create();

        $this->actingAs($this->doctor)->post(route('observations.store', $note), ['observation' => 'Pain is atypical.', 'recommendation' => 'Stress test next week.'])
            ->assertSessionHasNoErrors();
        $this->actingAs($nurse)->post(route('observations.store', $note), ['observation' => 'x'])->assertForbidden();

        $observation = $note->observations()->sole();
        $this->assertSame($this->patient->id, $observation->patient_id);

        $this->actingAs($nurse)->get(route('patients.show', $this->patient))->assertOk()
            ->assertSee('Timeline')
            ->assertSee('Pain is atypical.')
            ->assertSee('Stress test next week.')
            ->assertSee('hypertension (I10)')
            ->assertSee('amlodipine 5 mg daily');

        $this->actingAs(User::factory()->create())->delete(route('observations.destroy', $observation))->assertForbidden();
        $this->actingAs($this->doctor)->delete(route('observations.destroy', $observation));
        $this->assertModelMissing($observation);
    }

    public function test_the_admin_manages_the_dictionary(): void
    {
        $this->actingAs($this->admin)->get('/admin/dictionary?q=HTN')->assertOk()->assertSee('hypertension');

        $this->actingAs($this->admin)->post('/admin/dictionary', ['term' => 'Asthma attack', 'category' => 'diagnosis', 'icd10_code' => 'j45.901', 'is_critical' => 1]);
        $term = MedicalTerm::where('term', 'asthma attack')->sole();
        $this->assertSame('J45.901', $term->icd10_code);
        $this->assertTrue($term->is_critical);

        $this->actingAs($this->admin)->post(route('admin.dictionary.synonyms.store', $term), ['synonym' => 'AA']);
        $synonym = $term->synonyms()->sole();
        $this->actingAs($this->admin)->patch(route('admin.dictionary.update', $term), ['category' => 'symptom', 'icd10_code' => '']);
        $this->assertSame(['symptom', null, false], [$term->fresh()->category, $term->fresh()->icd10_code, $term->fresh()->is_critical]);

        $this->actingAs($this->admin)->delete(route('admin.dictionary.synonyms.destroy', $synonym));
        $this->assertModelMissing($synonym);

        $this->actingAs($this->doctor)->get('/admin/dictionary')->assertForbidden();
    }
}
