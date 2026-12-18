<?php

namespace Tests\Feature;

use App\Analysis\NoteAnalyzer;
use App\Models\ApiClient;
use App\Models\ClinicalNote;
use App\Models\Patient;
use App\Models\User;
use App\Services\FhirMapper;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-40 the simulated FHIR API and FR-41 the Mock EHR page (SDD 7.5). */
class FhirApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-ehr-key';

    private User $doctor;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, DictionarySeeder::class]);
        $this->doctor = User::factory()->create();
        ApiClient::create(['name' => 'Mock EHR', 'api_key_hash' => ApiClient::hashKey(self::KEY), 'is_active' => true, 'created_by' => User::factory()->admin()->create()->id]);

        $this->patient = Patient::factory()->create(['mrn' => '240891', 'first_name' => 'Daniel', 'last_name' => 'Hughes', 'gender' => 'male', 'date_of_birth' => '1966-03-14']);
        $note = ClinicalNote::create([
            'patient_id' => $this->patient->id, 'author_id' => $this->doctor->id, 'note_type' => 'progress',
            'raw_text' => "Hx of HTN and type 2 diabetes. Denies chest pain.\nMother had breast cancer.\nMEDICATIONS:\nLisinopril 20 mg PO daily\nMetformin 1000 mg twice daily\nBP 165/100, HR 88, Temp 100.4 F, SpO2 97%.",
            'created_at' => '2025-01-12 10:30:00',
        ]);
        app(NoteAnalyzer::class)->analyze($note->load('patient.allergies'));
    }

    private function api(string $method, string $uri, array $body = [], ?string $key = self::KEY)
    {
        return $this->json($method, $uri, $body, $key === null ? [] : ['X-API-Key' => $key]);
    }

    public function test_all_four_fhir_types_return_a_bundle_for_a_demo_mrn(): void
    {
        // Step 5 is done when this works (build plan)
        $patient = $this->api('GET', '/api/fhir/Patient/240891')->assertOk()->assertHeader('Content-Type', 'application/fhir+json');
        $patient->assertJson([
            'resourceType' => 'Patient', 'id' => '240891',
            'identifier' => [['system' => FhirMapper::MRN_SYSTEM, 'value' => '240891']],
            'name' => [['family' => 'Hughes', 'given' => ['Daniel']]], 'gender' => 'male', 'birthDate' => '1966-03-14',
            'meta' => ['tag' => [['code' => 'SIMULATED']]],
        ]);

        foreach (FhirMapper::SEARCH_TYPES as $type) {
            $this->api('GET', "/api/fhir/$type?patient=240891")->assertOk()
                ->assertJson(['resourceType' => 'Bundle', 'type' => 'searchset'])
                ->assertJsonPath('entry.0.resource.resourceType', $type)
                ->assertJsonPath('entry.0.resource.subject.reference', 'Patient/240891');
        }
    }

    public function test_conditions_have_icd10_codes_and_leave_out_negated_and_family_findings(): void
    {
        $conditions = collect($this->api('GET', '/api/fhir/Condition?patient=240891')->json('entry'))->pluck('resource');

        $this->assertEqualsCanonicalizing(['hypertension', 'type 2 diabetes mellitus'], $conditions->pluck('code.text')->all());
        $this->assertSame(['system' => 'http://hl7.org/fhir/sid/icd-10', 'code' => 'I10', 'display' => 'hypertension'], $conditions->firstWhere('code.text', 'hypertension')['code']['coding'][0]);
        $this->assertSame('2025-01-12', $conditions->first()['recordedDate']);
        $this->assertSame('provisional', $conditions->first()['verificationStatus']['coding'][0]['code'], 'not yet confirmed by a doctor');
    }

    public function test_medications_carry_their_dose_and_vitals_their_loinc_code(): void
    {
        $meds = collect($this->api('GET', '/api/fhir/MedicationStatement?patient=240891')->json('entry'))->pluck('resource');
        $this->assertSame('20 mg daily', $meds->firstWhere('medicationCodeableConcept.text', 'lisinopril')['dosage'][0]['text']);

        $obs = collect($this->api('GET', '/api/fhir/Observation?patient=240891')->json('entry'))->pluck('resource');
        $bp = $obs->firstWhere('code.coding.0.code', '85354-9');
        $this->assertSame([165, 100], array_column(array_column($bp['component'], 'valueQuantity'), 'value'));
        $this->assertSame('A', $bp['interpretation'][0]['coding'][0]['code']);
        $temp = $obs->firstWhere('code.coding.0.code', '8310-5');
        $this->assertEquals(['value' => 38.0, 'unit' => '°C'], array_intersect_key($temp['valueQuantity'], ['value' => 1, 'unit' => 1]), '°F is converted');
    }

    public function test_every_call_needs_a_valid_key_and_is_audited(): void
    {
        $this->api('GET', '/api/fhir/Patient/240891', [], null)->assertUnauthorized()->assertJsonPath('resourceType', 'OperationOutcome');
        $this->api('GET', '/api/fhir/Patient/240891', [], 'wrong')->assertUnauthorized();
        ApiClient::query()->update(['is_active' => false]);
        $this->api('GET', '/api/fhir/Patient/240891')->assertUnauthorized();
        ApiClient::query()->update(['is_active' => true]);
        $this->api('GET', '/api/fhir/Patient/240891')->assertOk();

        $this->assertSame(4, \App\Models\AuditLog::where('action', 'like', 'api_%')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'api_denied']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'api_read', 'table_name' => 'api_clients']);
        $this->assertNotNull(ApiClient::sole()->last_used_at);
    }

    public function test_unknown_patients_and_missing_parameters_get_an_operation_outcome(): void
    {
        $this->api('GET', '/api/fhir/Patient/999999')->assertNotFound()->assertJsonPath('issue.0.code', 'not-found');
        $this->api('GET', '/api/fhir/Condition')->assertStatus(400)->assertJsonPath('issue.0.code', 'required');
        $this->api('GET', '/api/fhir/Encounter?patient=240891')->assertNotFound();
    }

    public function test_a_bundle_creates_a_patient_whose_data_is_analysed(): void
    {
        $response = $this->api('POST', '/api/fhir/Bundle', FhirMapper::sampleBundle())->assertOk()
            ->assertJsonPath('type', 'transaction-response')
            ->assertJsonPath('entry.0.response.status', '201 Created');

        $patient = Patient::where('last_name', 'Farouk')->sole();
        $this->assertSame(['Nadia', 'female', '1968-04-02'], [$patient->first_name, $patient->gender, $patient->date_of_birth->toDateString()]);
        $this->assertSame("Patient/{$patient->mrn}", $response->json('entry.0.response.location'));

        $note = $patient->notes()->sole();
        $this->assertSame(ClinicalNote::STATUS_ANALYZED, $note->status);
        $this->assertStringContainsString('Imported from the simulated EHR', $note->raw_text);

        // What went in comes back out
        $conditions = collect($this->api('GET', "/api/fhir/Condition?patient={$patient->mrn}")->json('entry'))->pluck('resource.code.text');
        $this->assertEqualsCanonicalizing(['hypertension', 'type 2 diabetes mellitus'], $conditions->all());
        $meds = collect($this->api('GET', "/api/fhir/MedicationStatement?patient={$patient->mrn}")->json('entry'))->pluck('resource.dosage.0.text', 'resource.medicationCodeableConcept.text');
        $this->assertSame(['metformin' => '500 mg twice daily', 'amlodipine' => '5 mg daily'], $meds->all());
        $this->assertSame(['bp' => '150/95', 'hr' => '84'], $patient->vitalSigns()->pluck('value', 'type')->all());
        $this->assertTrue($note->alerts()->where('message', 'like', 'High blood pressure%')->exists());
        $this->assertSame($note->author_id, ApiClient::sole()->created_by, 'API imports are written under the key owner');
    }

    public function test_a_bundle_updates_a_known_patient_by_mrn(): void
    {
        $this->api('POST', '/api/fhir/Bundle', ['resourceType' => 'Bundle', 'type' => 'collection', 'entry' => [
            ['resource' => ['resourceType' => 'Patient', 'identifier' => [['system' => FhirMapper::MRN_SYSTEM, 'value' => '240891']], 'name' => [['family' => 'Hughes-Smith', 'given' => ['Daniel']]]]],
            ['resource' => ['resourceType' => 'Observation', 'subject' => ['reference' => 'Patient/240891'], 'code' => ['coding' => [['system' => 'http://loinc.org', 'code' => '8867-4']]], 'valueQuantity' => ['value' => 72]]],
        ]])->assertOk()->assertJsonPath('entry.0.response.status', '200 OK');

        $this->assertSame(['Hughes-Smith', 'male'], [$this->patient->fresh()->last_name, $this->patient->fresh()->gender], 'only what was sent changes');
        $this->assertSame(1, Patient::count());
        $this->assertSame(2, $this->patient->notes()->count());
    }

    public function test_a_broken_bundle_saves_nothing(): void
    {
        $this->api('POST', '/api/fhir/Bundle', ['resourceType' => 'Bundle', 'entry' => [
            ['fullUrl' => 'urn:a', 'resource' => ['resourceType' => 'Patient', 'name' => [['family' => 'Doe', 'given' => ['Jane']]], 'gender' => 'female', 'birthDate' => '1980-01-01']],
            ['resource' => ['resourceType' => 'Condition', 'subject' => ['reference' => 'Patient/nobody'], 'code' => ['text' => 'asthma']]],
        ]])->assertStatus(422)->assertJsonPath('resourceType', 'OperationOutcome')
            ->assertJsonPath('issue.0.diagnostics', 'Entry 1 (Condition) points at "Patient/nobody", which is not a patient in this bundle or in CNAS.');
        $this->api('POST', '/api/fhir/Bundle', ['resourceType' => 'Patient'])->assertStatus(422);

        $this->assertSame(1, Patient::count());
    }

    public function test_the_mock_ehr_page_shows_the_banner_and_the_data(): void
    {
        $this->actingAs($this->doctor)->get('/mock-ehr?patient=240891&type=MedicationStatement')->assertOk()
            ->assertSee('Simulated EHR: not connected to a real hospital system.')
            ->assertSee('GET /api/fhir/MedicationStatement?patient=240891')
            ->assertSee('lisinopril')->assertSee('20 mg daily')
            ->assertSee('Import bundle');
        $this->actingAs(User::factory()->admin()->create())->get('/mock-ehr?type=Observation')->assertOk()
            ->assertSee('85354-9')->assertSee('Only doctors import bundles.')->assertDontSee('Import bundle</button>', false);
        $this->actingAs(User::factory()->nurse()->create())->get('/mock-ehr')->assertForbidden();
    }

    public function test_a_doctor_imports_the_sample_from_the_page(): void
    {
        $this->actingAs($this->doctor)->post('/mock-ehr/import', ['bundle' => json_encode(FhirMapper::sampleBundle())])
            ->assertRedirect()
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'created. 2 conditions, 2 medications and 2 observations went into 1 analysed note.'));
        $this->assertSame($this->doctor->id, Patient::where('last_name', 'Farouk')->sole()->notes()->sole()->author_id);

        $this->actingAs($this->doctor)->post('/mock-ehr/import', ['bundle' => '{not json'])->assertSessionHasErrors('bundle');
        $this->actingAs(User::factory()->admin()->create())->post('/mock-ehr/import', ['bundle' => '{}'])->assertForbidden();
    }
}
