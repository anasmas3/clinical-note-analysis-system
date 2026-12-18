<?php

namespace Tests\Feature;

use App\Analysis\NoteAnalyzer;
use App\Models\ClinicalNote;
use App\Models\MedicalTerm;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-38 report builder and FR-39 exports. */
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, DictionarySeeder::class]);
        $this->doctor = User::factory()->create();
    }

    private function note(Patient $patient, string $text, string $at): ClinicalNote
    {
        $note = ClinicalNote::create([
            'patient_id' => $patient->id, 'author_id' => $this->doctor->id, 'note_type' => 'progress',
            'raw_text' => $text, 'created_at' => $at, 'updated_at' => $at,
        ]);
        app(NoteAnalyzer::class)->analyze($note->load('patient.allergies'));

        return $note;
    }

    private function term(string $name): int
    {
        return MedicalTerm::where('term', $name)->value('id');
    }

    public function test_doctors_and_admins_open_reports_but_nurses_do_not(): void
    {
        $this->actingAs($this->doctor)->get('/reports')->assertOk()->assertSee('Patient demographics');
        $this->actingAs(User::factory()->admin()->create())->get('/reports')->assertOk();
        $this->actingAs(User::factory()->nurse()->create())->get('/reports')->assertForbidden();
    }

    public function test_demographics_by_age_group_and_gender(): void
    {
        Patient::factory()->create(['gender' => 'female', 'date_of_birth' => now()->subYears(30)]);
        Patient::factory()->create(['gender' => 'male', 'date_of_birth' => now()->subYears(70)]);
        Patient::factory()->create(['gender' => 'female', 'date_of_birth' => now()->subYears(70)]);

        $this->actingAs($this->doctor)->get('/reports?type=demographics')->assertOk()
            ->assertSeeInOrder(['18-39', '1', '0', '1'])
            ->assertSeeInOrder(['65+', '1', '1', '2', '66.7'])
            ->assertSeeInOrder(['All ages', '2', '1', '3', '100']);
        $this->actingAs($this->doctor)->get('/reports?type=demographics&gender=male')->assertSeeInOrder(['All ages', '0', '1', '1']);
    }

    public function test_diagnosis_trends_count_notes_per_month_and_skip_negated_ones(): void
    {
        $patient = Patient::factory()->create();
        $this->note($patient, 'Hx of HTN.', '2025-01-10 09:00');
        $this->note($patient, 'Known hypertension. Pneumonia ruled out.', '2025-02-03 09:00');
        $this->note($patient, 'Hypertension, well controlled.', '2025-02-20 09:00');

        $this->actingAs($this->doctor)->get('/reports?type=diagnoses')->assertOk()
            ->assertSeeInOrder(['Jan 2025', 'hypertension', 'I10', '1', '1'])
            ->assertSeeInOrder(['Feb 2025', 'hypertension', 'I10', '2', '1']);
        $csv = $this->actingAs($this->doctor)->get('/reports/export/csv?type=diagnoses')->getContent();
        $this->assertStringNotContainsString('pneumonia', $csv, 'a ruled-out diagnosis is not counted');
        $this->actingAs($this->doctor)->get('/reports?type=diagnoses&from=2025-02-01')->assertDontSee('Jan 2025');
    }

    public function test_treatment_efficacy_compares_before_and_after_the_start(): void
    {
        $patient = Patient::factory()->create();
        $this->note($patient, 'Headache and dizziness. BP 170/100, HR 90.', '2025-01-05 09:00');
        $this->note($patient, 'Plan: start amlodipine 5 mg daily. BP 160/96.', '2025-01-10 09:00');
        $this->note($patient, 'No headache. BP 130/84, HR 72.', '2025-02-10 09:00');

        $this->actingAs($this->doctor)->get('/reports?type=efficacy&medication='.$this->term('amlodipine'))->assertOk()
            ->assertSee('1 patient started it; 2 notes before and 1 after.')
            ->assertSeeInOrder(['Systolic BP (mmHg)', '165.0', '130.0', '-35.0'])
            ->assertSeeInOrder(['Heart rate (bpm)', '90.0', '72.0', '-18.0'])
            ->assertSeeInOrder(['Symptom mentions per note', '1.0', '0.0', '-1.0']);

        $this->actingAs($this->doctor)->get('/reports?type=efficacy')->assertSee('Choose a medication');
    }

    public function test_reports_export_as_pdf_csv_and_excel(): void
    {
        Patient::factory()->create(['first_name' => '=HYPERLINK("x")', 'gender' => 'female', 'date_of_birth' => now()->subYears(30)]);

        $pdf = $this->actingAs($this->doctor)->get('/reports/export/pdf?type=demographics');
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('attachment; filename="patient-demographics-', $pdf->headers->get('Content-Disposition'));

        $csv = $this->actingAs($this->doctor)->get('/reports/export/csv?type=demographics&gender=female')->assertOk();
        $this->assertStringContainsString("\"Age group\",Female,Male,Patients,\"Share (%)\"\n0-17,0,0,0,0\n18-39,1,0,1,100\n", $csv->getContent());
        $this->assertStringContainsString('Filters: female patients.', $csv->getContent());

        $xlsx = $this->actingAs($this->doctor)->get('/reports/export/xlsx?type=demographics')->assertOk();
        $this->assertStringStartsWith('PK', $xlsx->getContent(), 'an .xlsx file is a zip archive');

        $this->actingAs($this->doctor)->get('/reports/export/doc')->assertNotFound();
        $this->assertDatabaseHas('audit_logs', ['action' => 'export', 'user_id' => $this->doctor->id]);
    }

    public function test_a_patient_summary_is_exported_as_pdf(): void
    {
        $patient = Patient::factory()->create();
        $this->note($patient, 'Hx of HTN, on amlodipine 5mg daily. BP 150/90.', '2025-01-10 09:00');

        $response = $this->actingAs(User::factory()->nurse()->create())->get(route('patients.summary', $patient));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('patient-'.$patient->mrn.'-summary.pdf', $response->headers->get('Content-Disposition'));
        $this->actingAs(User::factory()->admin()->create())->get(route('patients.summary', $patient))->assertForbidden();
    }
}
