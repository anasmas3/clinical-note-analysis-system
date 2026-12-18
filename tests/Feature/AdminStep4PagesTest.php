<?php

namespace Tests\Feature;

use App\Analysis\NoteAnalyzer;
use App\Models\ClinicalNote;
use App\Models\Patient;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** FR-09 note submissions, FR-10 settings and FR-11 analytics. */
class AdminStep4PagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, DictionarySeeder::class]);
        $this->admin = User::factory()->admin()->create();
    }

    private function note(array $fields = []): ClinicalNote
    {
        return ClinicalNote::create($fields + [
            'patient_id' => Patient::factory()->create()->id,
            'author_id' => User::factory()->create()->id,
            'note_type' => 'progress',
            'raw_text' => 'Pt c/o chest pain. BP 165/100.',
        ]);
    }

    public function test_only_the_admin_opens_the_admin_pages(): void
    {
        foreach (['/admin/notes', '/admin/settings', '/admin/analytics', '/admin/feedback', '/admin/dictionary'] as $page) {
            $this->actingAs($this->admin)->get($page)->assertOk();
            foreach (['doctor', 'nurse', 'patient'] as $role) {
                $this->actingAs(User::factory()->role($role)->create())->get($page)->assertForbidden();
            }
        }
    }

    public function test_note_submissions_list_every_note_and_retry_a_failed_one(): void
    {
        $failed = $this->note(['status' => ClinicalNote::STATUS_FAILED]);
        $draft = $this->note();

        $this->actingAs($this->admin)->get('/admin/notes')->assertOk()
            ->assertSee($failed->patient->fullName())->assertSee($draft->author->full_name)->assertSee('Retry analysis');
        $this->actingAs($this->admin)->get('/admin/notes?status=failed')->assertSee($failed->patient->fullName())->assertDontSee($draft->patient->fullName());

        $this->actingAs($this->admin)->post(route('admin.notes.retry', $failed))->assertSessionHasNoErrors();
        $this->assertSame(ClinicalNote::STATUS_ANALYZED, $failed->fresh()->status);

        $this->actingAs($this->admin)->post(route('admin.notes.retry', $draft))->assertSessionHasErrors('retry');
        $this->assertSame(ClinicalNote::STATUS_DRAFT, $draft->fresh()->status, 'a draft may be a scan waiting for its OCR check');
    }

    private function settings(array $changes = []): array
    {
        $values = collect(config('cnas.settings'))->map(fn ($s) => $s['default'])->all();
        $values['allowed_file_types'] = explode(',', $values['allowed_file_types']);
        unset($values['ocr_enabled'], $values['ml_enabled']);

        return array_merge($values, ['ocr_enabled' => '1'], $changes);
    }

    public function test_a_changed_setting_is_saved_used_and_logged(): void
    {
        $this->actingAs($this->admin)->patch('/admin/settings', $this->settings(['bp_systolic_high' => 130]))
            ->assertRedirect('/admin/settings')->assertSessionHas('status', 'Saved. Changed: High systolic BP (mmHg).');

        $row = SystemSetting::find('bp_systolic_high');
        $this->assertSame(['130', $this->admin->id], [$row->setting_value, $row->updated_by]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'setting:bp_systolic_high', 'user_id' => $this->admin->id]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'setting:hr_high']);

        $note = $this->note(['raw_text' => 'BP 135/80.']);
        app(NoteAnalyzer::class)->analyze($note);
        $this->assertSame('High blood pressure 135/80', $note->alerts()->value('message'), 'the new threshold is used');
    }

    public function test_impossible_settings_are_refused(): void
    {
        $this->actingAs($this->admin)->patch('/admin/settings', $this->settings(['hr_low' => 100, 'hr_high' => 90, 'ml_url' => 'https://example.com/entities', 'allowed_file_types' => []]))
            ->assertSessionHasErrors(['hr_low', 'allowed_file_types']);
        $this->actingAs($this->admin)->patch('/admin/settings', $this->settings(['ml_url' => 'https://example.com/entities']))
            ->assertSessionHasErrors(['ml_url']);

        $this->assertNull(SystemSetting::where('setting_key', 'hr_low')->whereNotNull('updated_by')->first());
    }

    public function test_switching_ocr_off_and_limiting_file_types_affect_uploads(): void
    {
        Storage::fake('local');
        $this->actingAs($this->admin)->patch('/admin/settings', $this->settings(['allowed_file_types' => ['txt', 'pdf'], 'ocr_enabled' => '0']))
            ->assertSessionHasNoErrors();

        $settings = app(SettingsService::class);
        $this->assertSame(['txt', 'pdf'], $settings->allowedFileTypes());
        $this->assertSame('0', SystemSetting::find('ocr_enabled')->setting_value);

        $doctor = User::factory()->create();
        $this->actingAs($doctor)->get('/notes/new')->assertSee('A .txt or .pdf file, up to 25 MB.')->assertSee('accept=".txt,.pdf"', false);
        $this->actingAs($doctor)->post('/notes', [
            'patient_id' => Patient::factory()->create()->id, 'note_type' => 'progress', 'input' => 'upload',
            'file' => UploadedFile::fake()->createWithContent('note.docx', 'x'),
        ])->assertSessionHasErrors(['file' => 'Upload a .txt or .pdf file.']);
    }

    public function test_analytics_show_ratings_corrections_and_usage(): void
    {
        $doctor = User::factory()->create();
        $patient = Patient::factory()->create();
        $this->actingAs($doctor)->post('/notes', ['patient_id' => $patient->id, 'note_type' => 'progress', 'input' => 'typed', 'raw_text' => 'Pt c/o chest pain. Denies fever.']);
        $note = ClinicalNote::sole();
        $this->actingAs($doctor)->post(route('notes.rate', $note), ['accuracy_rating' => 4, 'usefulness_rating' => 2]);
        $this->actingAs($doctor)->delete(route('findings.destroy', $note->entities()->first()));

        $this->actingAs($this->admin)->get('/admin/analytics?from='.now()->subDays(6)->toDateString().'&to='.now()->toDateString())->assertOk()
            ->assertSee('4.0<span class="stat-card-unit"> / 5</span>', false)
            ->assertSee('1 added, edited or removed out of 2 findings.')
            ->assertSee('1 note written, 1 analysis run.')
            ->assertSee('Notes and analyses per day')
            ->assertSee($doctor->full_name);

        $this->actingAs($this->admin)->get('/admin/analytics?from=2025-01-01&to=2025-12-31')->assertOk()->assertSee('Notes and analyses per month')->assertSee('Nothing to show for these dates.');
        $this->actingAs($this->admin)->get('/admin/analytics?from=2025-02-01&to=2025-01-01')->assertSessionHasErrors('to');
    }
}
