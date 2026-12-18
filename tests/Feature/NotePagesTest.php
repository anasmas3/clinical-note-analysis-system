<?php

namespace Tests\Feature;

use App\Models\ClinicalNote;
use App\Models\Patient;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** FR-14 to FR-19 and FR-30: writing, uploading, checking, editing and reviewing notes. */
class NotePagesTest extends TestCase
{
    use RefreshDatabase;

    private const TEXT = 'Pt c/o chest pain x2 days. Denies fever. BP 165/100, HR 92. Hx of HTN, on amlodipine 5mg daily.';

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, DictionarySeeder::class]);
        $this->patient = Patient::factory()->create();
        Storage::fake('local');
    }

    private function writeNote(User $author, array $fields = []): ClinicalNote
    {
        $this->actingAs($author)->post('/notes', $fields + [
            'patient_id' => $this->patient->id, 'note_type' => 'progress', 'input' => 'typed', 'raw_text' => self::TEXT,
        ]);

        return ClinicalNote::latest('id')->firstOrFail();
    }

    /** A real 1x1 PNG, so the test needs no GD extension. */
    private function scan(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('scan.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    }

    public function test_a_typed_note_is_saved_analysed_and_shown_with_highlights(): void
    {
        $doctor = User::factory()->create();

        $response = $this->actingAs($doctor)->post('/notes', [
            'patient_id' => $this->patient->id, 'note_type' => 'progress', 'input' => 'typed', 'raw_text' => self::TEXT,
        ]);

        $note = ClinicalNote::sole();
        $response->assertRedirect(route('notes.review', $note));
        $this->assertSame(ClinicalNote::STATUS_ANALYZED, $note->status);

        $this->actingAs($doctor)->get(route('notes.review', $note))->assertOk()
            ->assertSee('CNAS supports, and does not replace, clinical judgement.')      // NFR-28
            ->assertSee('<span class="hl hl-symptom" id="hl-', false)
            ->assertSee('hl-symptom is-negated', false)                                // Denies fever
            ->assertSee('High blood pressure 165/100')
            ->assertSee('Main complaint:');
    }

    public function test_note_text_is_escaped_on_the_review_page(): void
    {
        $note = $this->writeNote(User::factory()->create(), ['raw_text' => '<script>alert(1)</script> chest pain']);

        $this->get(route('notes.review', $note))->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_a_text_file_is_read_and_stored_privately(): void
    {
        $nurse = User::factory()->nurse()->create();
        $file = UploadedFile::fake()->createWithContent('visit.txt', self::TEXT);

        $this->actingAs($nurse)->post('/notes', [
            'patient_id' => $this->patient->id, 'note_type' => 'nursing', 'input' => 'upload', 'file' => $file,
        ])->assertSessionHasNoErrors();

        $note = ClinicalNote::sole();
        $stored = $note->files()->sole();
        $this->assertSame(self::TEXT, $note->raw_text);
        $this->assertSame('visit.txt', $stored->original_name);
        $this->assertStringStartsWith('notes/', $stored->stored_path);
        Storage::disk('local')->assertExists($stored->stored_path);

        // FR-17: Doctors and Nurses can open it, others cannot
        $this->actingAs($nurse)->get(route('notes.files.download', [$note, $stored]))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('notes.files.download', [$note, $stored]))->assertForbidden();
    }

    public function test_wrong_file_types_are_refused(): void
    {
        $this->actingAs(User::factory()->create())->post('/notes', [
            'patient_id' => $this->patient->id, 'note_type' => 'progress', 'input' => 'upload',
            'file' => UploadedFile::fake()->createWithContent('run.php', '<?php echo 1;'),
        ])->assertSessionHasErrors(['file' => 'Upload a .txt, .docx or .pdf file, or a .jpg or .png scan.']);
        $this->assertSame(0, ClinicalNote::count());
    }

    public function test_a_scan_is_refused_when_ocr_is_off(): void
    {
        SystemSetting::where('setting_key', 'ocr_enabled')->update(['setting_value' => '0']);

        $this->actingAs(User::factory()->create())->post('/notes', [
            'patient_id' => $this->patient->id, 'note_type' => 'progress', 'input' => 'upload',
            'file' => $this->scan(),
        ])->assertSessionHasErrors('file');

        $this->assertStringContainsString('OCR is not available', session('errors')->first('file'));
        $this->assertSame(0, ClinicalNote::count());
    }

    public function test_a_scan_is_read_with_ocr_checked_then_analysed(): void
    {
        $tsv = "level\tpage_num\tblock_num\tpar_num\tline_num\tword_num\tleft\ttop\twidth\theight\tconf\ttext\n"
            ."5\t1\t1\t1\t1\t1\t0\t0\t1\t1\t60\tchest\n5\t1\t1\t1\t1\t2\t0\t0\t1\t1\t70\tpian\n";
        Process::fake(fn (PendingProcess $p) => in_array('--version', (array) $p->command, true)
            ? Process::result('tesseract 5.5')
            : Process::result($tsv));
        $doctor = User::factory()->create();

        $this->actingAs($doctor)->post('/notes', [
            'patient_id' => $this->patient->id, 'note_type' => 'progress', 'input' => 'upload',
            'file' => $this->scan(),
        ]);

        $note = ClinicalNote::sole();
        $this->assertSame(ClinicalNote::STATUS_DRAFT, $note->status, 'not analysed until the text is checked');
        $this->assertTrue($note->files()->sole()->ocr_used);
        $this->assertSame(65.0, $note->files()->sole()->ocr_confidence);

        $this->actingAs($doctor)->get(route('notes.ocr', $note))->assertOk()
            ->assertSee('Low OCR confidence: 65%')->assertSee('chest pian');

        $this->actingAs($doctor)->post(route('notes.ocr.confirm', $note), ['raw_text' => 'chest pain'])
            ->assertRedirect(route('notes.review', $note));
        $this->assertSame(ClinicalNote::STATUS_ANALYZED, $note->fresh()->status);
        $this->assertSame(1, $note->alerts()->count());
    }

    public function test_editing_a_reviewed_note_analyses_it_again_and_needs_a_new_review(): void
    {
        $doctor = User::factory()->create();
        $note = $this->writeNote($doctor);
        $this->actingAs($doctor)->post(route('notes.review.save', $note));
        $this->assertSame(ClinicalNote::STATUS_REVIEWED, $note->fresh()->status);

        $this->actingAs($doctor)->patch(route('notes.update', $note), ['note_type' => 'progress', 'raw_text' => 'Denies chest pain. BP 120/80.']);

        $note->refresh();
        $this->assertSame(ClinicalNote::STATUS_ANALYZED, $note->status);
        $this->assertSame(0, $note->alerts()->count(), 'old alerts are replaced');
    }

    public function test_nurses_view_notes_but_only_authors_and_doctors_edit_and_only_doctors_review(): void
    {
        $note = $this->writeNote(User::factory()->create());
        $nurse = User::factory()->nurse()->create();

        $this->actingAs($nurse)->get(route('notes.review', $note))->assertOk()->assertDontSee('Save review')->assertDontSee('Acknowledge');
        $this->actingAs($nurse)->get(route('notes.edit', $note))->assertForbidden();
        $this->actingAs($nurse)->post(route('notes.review.save', $note))->assertForbidden();

        $own = $this->writeNote($nurse);
        $this->actingAs($nurse)->get(route('notes.edit', $own))->assertOk();
    }

    public function test_a_failed_analysis_keeps_the_note_and_can_be_retried(): void
    {
        $doctor = User::factory()->create();
        $note = $this->writeNote($doctor);
        $note->update(['status' => ClinicalNote::STATUS_FAILED]);

        $this->actingAs($doctor)->get(route('notes.review', $note))->assertSee('The analysis of this note failed.')->assertSee('Retry analysis');
        $this->actingAs($doctor)->post(route('notes.retry', $note))->assertRedirect(route('notes.review', $note));

        $this->assertSame(ClinicalNote::STATUS_ANALYZED, $note->fresh()->status);
    }
}
