<?php

namespace Tests\Feature;

use App\Models\ApiClient;
use App\Models\ClinicalNote;
use App\Models\MedicalTerm;
use App\Models\Patient;
use App\Models\TermSynonym;
use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Step 2 is done when migrate:fresh --seed builds the full demo database.
 */
class DemoDatabaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seed_builds_the_demo_database(): void
    {
        $this->assertSame(8, User::count());
        $this->assertSame(7, Patient::count());
        $this->assertSame(6, ClinicalNote::count());
        $this->assertSame(count(config('cnas.settings')), \App\Models\SystemSetting::count());
        $this->assertGreaterThan(80, MedicalTerm::count());
        $this->assertSame(5, \App\Models\ForumThread::count());
        $this->assertSame(10, \App\Models\DoctorSchedule::count());   // 2 active doctors x Sunday-Thursday
    }

    public function test_seeding_twice_makes_no_duplicates(): void
    {
        $before = [Patient::count(), MedicalTerm::count(), TermSynonym::count(), ClinicalNote::count(), \App\Models\ForumPost::count()];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, [Patient::count(), MedicalTerm::count(), TermSynonym::count(), ClinicalNote::count(), \App\Models\ForumPost::count()]);
    }

    public function test_demo_records_are_linked_correctly(): void
    {
        $patient = Patient::where('mrn', '240891')->first();

        $this->assertSame('Daniel Hughes', $patient->fullName());
        $this->assertEqualsCanonicalizing(['penicillin', 'sulfonamides'], $patient->allergies->pluck('substance')->all());
        $this->assertNull($patient->account, 'demo records start unlinked (FR-47 happens in step 6)');

        $note = $patient->notes->first();
        $this->assertSame('Dr. Sarah Mitchell', $note->author->full_name);
        $this->assertSame(ClinicalNote::STATUS_ANALYZED, $note->status, 'the seeder runs the analysis engine on each demo note');
        $this->assertTrue($note->entities()->where('entity_text', 'Lisinopril')->where('value', '20')->exists());
        $this->assertStringContainsString('MRN 240891', $note->raw_text);
        $this->assertStringContainsString('Lisinopril 20 mg PO daily', $note->raw_text);
    }

    public function test_dictionary_has_synonyms_and_leaves_the_feedback_demo_terms_out(): void
    {
        $this->assertSame('hypertension', TermSynonym::where('synonym', 'HTN')->first()->term->term);
        $this->assertSame('I10', MedicalTerm::where('term', 'hypertension')->value('icd10_code'));
        $this->assertTrue(MedicalTerm::where('term', 'chest pain')->first()->is_critical);

        foreach (['salbutamol', 'panadol'] as $missed) {
            $this->assertFalse(MedicalTerm::where('term', $missed)->exists());
            $this->assertFalse(TermSynonym::where('synonym', $missed)->exists());
        }
    }

    public function test_settings_come_from_the_table_with_config_defaults(): void
    {
        $settings = app(SettingsService::class);
        $this->assertSame(15, $settings->int('session_timeout_min'));
        $this->assertSame(140, $settings->int('bp_systolic_high'));

        \App\Models\SystemSetting::where('setting_key', 'bp_systolic_high')->update(['setting_value' => '150']);
        $this->assertSame(150, (new SettingsService)->int('bp_systolic_high'));
    }

    public function test_mock_ehr_key_is_stored_only_as_a_hash(): void
    {
        $client = ApiClient::findActiveByKey(config('cnas.demo_api_key'));

        $this->assertSame('Mock EHR', $client->name);
        $this->assertNotSame(config('cnas.demo_api_key'), $client->getRawOriginal('api_key_hash'));
        $this->assertNull(ApiClient::findActiveByKey('wrong-key'));
    }
}
