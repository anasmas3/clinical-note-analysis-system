<?php

namespace Tests\Feature;

use App\Analysis\NoteAnalyzer;
use App\Models\ClinicalNote;
use App\Models\ForumPost;
use App\Models\ForumReport;
use App\Models\ForumThread;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-42 to FR-45: the discussion forum, attached analyses, reports and moderation. */
class ForumTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private User $nurse;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, DictionarySeeder::class]);
        $this->doctor = User::factory()->create();
        $this->nurse = User::factory()->nurse()->create();
        $this->admin = User::factory()->admin()->create();
    }

    private function thread(?User $author = null, array $fields = []): ForumThread
    {
        return ForumThread::create($fields + ['author_id' => ($author ?? $this->doctor)->id, 'title' => 'Borderline HbA1c', 'body' => 'How do you read 6.4%?', 'status' => 'open']);
    }

    public function test_doctors_and_nurses_start_discussions_and_reply(): void
    {
        $this->actingAs($this->nurse)->post('/forum', ['title' => 'Triage templates', 'body' => "Should we share one?\nIdeas welcome."])
            ->assertRedirect();
        $thread = ForumThread::sole();
        $this->assertSame($this->nurse->id, $thread->author_id);

        $this->actingAs($this->doctor)->post(route('forum.reply', $thread), ['body' => 'Yes, please.'])->assertSessionHasNoErrors();
        $this->actingAs($this->doctor)->get('/forum')->assertOk()->assertSee('Triage templates')->assertSee('1</strong> reply', false);
        $this->actingAs($this->nurse)->get(route('forum.show', $thread))->assertOk()
            ->assertSee('Should we share one?<br />', false)->assertSee('Yes, please.');

        $this->actingAs($this->admin)->post('/forum', ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->actingAs(User::factory()->patient()->create())->get('/forum')->assertForbidden();
        $this->actingAs($this->admin)->get('/forum')->assertOk()->assertDontSee('Start a discussion');
    }

    public function test_authors_edit_and_delete_only_their_own_writing(): void
    {
        $thread = $this->thread();
        $post = $thread->posts()->create(['author_id' => $this->nurse->id, 'body' => 'First thought']);

        $this->actingAs($this->nurse)->patch(route('forum.posts.update', $post), ['body' => 'Second thought']);
        $this->assertSame('Second thought', $post->fresh()->body);
        $this->assertNotNull($post->fresh()->edited_at);
        $this->actingAs($this->doctor)->get(route('forum.show', $thread))->assertSee('edited.');

        $this->actingAs($this->doctor)->patch(route('forum.posts.update', $post), ['body' => 'Hijack'])->assertForbidden();
        $this->actingAs($this->doctor)->delete(route('forum.posts.destroy', $post))->assertForbidden();
        $this->actingAs($this->nurse)->patch(route('forum.update', $thread), ['title' => 'Mine now', 'body' => 'x'])->assertForbidden();

        // A discussion others replied to stays
        $this->actingAs($this->doctor)->delete(route('forum.destroy', $thread))->assertSessionHasErrors('thread');
        $this->actingAs($this->nurse)->delete(route('forum.posts.destroy', $post));
        $this->assertModelMissing($post);
        $this->actingAs($this->doctor)->delete(route('forum.destroy', $thread))->assertRedirect('/forum');
        $this->assertModelMissing($thread);
    }

    public function test_an_attached_analysis_never_shows_who_the_patient_is(): void
    {
        $this->travelTo('2026-12-18 10:00');   // the age band depends on today
        $patient = Patient::factory()->create(['first_name' => 'Maria', 'last_name' => 'Lopez', 'mrn' => '241234', 'national_id' => '27908091234567', 'date_of_birth' => '1979-08-09', 'gender' => 'female']);
        $note = ClinicalNote::create(['patient_id' => $patient->id, 'author_id' => $this->doctor->id, 'note_type' => 'progress',
            'raw_text' => "Patient: Maria Lopez, MRN 241234, DOB 09/08/1979.\nHx of HTN, on amlodipine 5 mg daily. c/o chest pain. BP 148/92."]);
        app(NoteAnalyzer::class)->analyze($note->load('patient.allergies'));

        // "Discuss in forum" from the review page
        $this->actingAs($this->doctor)->get(route('notes.review', $note))->assertSee(route('forum.create', ['note' => $note->id]));
        $this->actingAs($this->doctor)->get(route('forum.create', ['note' => $note->id]))->assertOk()->assertSee('hypertension (I10)');
        $this->actingAs($this->doctor)->post('/forum', ['title' => 'Atypical chest pain', 'body' => 'Thoughts?', 'attached_note_id' => $note->id]);
        $thread = ForumThread::sole();

        $page = $this->actingAs($this->nurse)->get(route('forum.show', $thread))->assertOk()
            ->assertSee('Attached analysis')
            ->assertSee('Female patient, 40 to 49 years old.')
            ->assertSee('hypertension (I10)')
            ->assertSee('amlodipine 5 mg daily')
            ->assertSee('chest pain')
            ->assertSee('Blood pressure 148/92 mmHg');
        foreach (['Maria', 'Lopez', '241234', '27908091234567', '1979', '09/08'] as $identifier) {
            $page->assertDontSee($identifier);
        }
    }

    public function test_only_analysed_notes_can_be_attached(): void
    {
        $note = ClinicalNote::create(['patient_id' => Patient::factory()->create()->id, 'author_id' => $this->doctor->id, 'note_type' => 'progress', 'raw_text' => 'Draft']);

        $this->actingAs($this->doctor)->post('/forum', ['title' => 'x', 'body' => 'y', 'attached_note_id' => $note->id])->assertStatus(422);
        $this->actingAs($this->doctor)->post('/forum', ['title' => 'x', 'body' => 'y', 'attached_note_id' => 999])->assertStatus(422);
        $this->assertSame(0, ForumThread::count());
    }

    public function test_others_report_writing_with_a_reason_once(): void
    {
        $thread = $this->thread();
        $post = $thread->posts()->create(['author_id' => $this->doctor->id, 'body' => 'Mrs Lopez in bed 4 again']);

        $this->actingAs($this->nurse)->post(route('forum.posts.report', $post), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($this->nurse)->post(route('forum.posts.report', $post), ['reason' => 'It names the patient']);
        $this->actingAs($this->nurse)->post(route('forum.posts.report', $post), ['reason' => 'Again']);
        $this->actingAs($this->nurse)->post(route('forum.report', $thread), ['reason' => 'Off topic']);
        $this->actingAs($this->doctor)->post(route('forum.posts.report', $post), ['reason' => 'Mine'])->assertForbidden();

        $this->assertSame(2, ForumReport::count());
        $this->assertDatabaseHas('forum_reports', ['post_id' => $post->id, 'reporter_id' => $this->nurse->id, 'reason' => 'It names the patient', 'status' => 'open']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'report', 'user_id' => $this->nurse->id]);
        $this->actingAs($this->nurse)->get(route('forum.show', $thread))->assertSee('You reported this reply.');
    }

    public function test_the_admin_hides_a_reported_reply_which_closes_the_report(): void
    {
        $thread = $this->thread();
        $post = $thread->posts()->create(['author_id' => $this->doctor->id, 'body' => 'Mrs Lopez in bed 4 again']);
        $report = ForumReport::create(['post_id' => $post->id, 'reporter_id' => $this->nurse->id, 'reason' => 'It names the patient', 'status' => 'open']);

        $this->actingAs($this->admin)->get('/admin/moderation')->assertOk()
            ->assertSee('Mrs Lopez in bed 4 again')->assertSee('It names the patient')->assertSee('Hide the reply');
        $this->actingAs($this->admin)->post(route('admin.moderation.posts.toggle', $post), ['report' => $report->id]);

        $this->assertTrue($post->fresh()->is_hidden);
        $this->assertSame(['resolved', $this->admin->id], [$report->fresh()->status, $report->fresh()->handled_by]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'hide', 'table_name' => 'forum_posts', 'record_id' => $post->id]);
        $this->actingAs($this->admin)->get('/admin/moderation')->assertSee('No reports to handle.')->assertSee('Closed by '.$this->admin->full_name);

        $this->actingAs($this->nurse)->get(route('forum.show', $thread))->assertDontSee('Mrs Lopez')->assertSee('1 reply hidden by a moderator.');
        $this->actingAs($this->doctor)->get(route('forum.show', $thread))->assertSee('Mrs Lopez')->assertSee('Hidden by a moderator', false);
        $this->actingAs($this->admin)->get(route('forum.show', $thread))->assertSee('Mrs Lopez');
    }

    public function test_the_admin_locks_hides_and_deletes_discussions(): void
    {
        $thread = $this->thread();

        $this->actingAs($this->admin)->post(route('admin.moderation.threads.status', $thread), ['status' => 'locked']);
        $this->assertSame('locked', $thread->fresh()->status);
        $this->actingAs($this->nurse)->post(route('forum.reply', $thread), ['body' => 'Late'])->assertSessionHasErrors('body');
        $this->actingAs($this->doctor)->patch(route('forum.update', $thread), ['title' => 'x', 'body' => 'y'])->assertForbidden();

        $this->actingAs($this->admin)->post(route('admin.moderation.threads.status', $thread), ['status' => 'hidden']);
        $this->actingAs($this->nurse)->get('/forum')->assertDontSee('Borderline HbA1c');
        $this->actingAs($this->nurse)->get(route('forum.show', $thread))->assertNotFound();
        $this->actingAs($this->admin)->get('/forum')->assertSee('Borderline HbA1c');

        $this->actingAs($this->admin)->post(route('admin.moderation.threads.status', $thread), ['status' => 'open']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'unhide', 'record_id' => $thread->id]);
        $this->actingAs($this->admin)->delete(route('admin.moderation.threads.destroy', $thread))->assertRedirect('/admin/moderation');
        $this->assertModelMissing($thread);

        foreach (['/admin/moderation'] as $page) {
            $this->actingAs($this->doctor)->get($page)->assertForbidden();
        }
        $this->actingAs($this->doctor)->post(route('admin.moderation.threads.status', $this->thread()), ['status' => 'locked'])->assertForbidden();
    }

    public function test_the_admin_suspends_an_author_who_then_cannot_log_in(): void
    {
        $thread = $this->thread($this->nurse);
        $report = ForumReport::create(['thread_id' => $thread->id, 'reporter_id' => $this->doctor->id, 'reason' => 'Abusive', 'status' => 'open']);

        $this->actingAs($this->admin)->post(route('admin.moderation.users.suspend', $this->nurse), ['report' => $report->id])->assertSessionHas('status');

        $this->assertSame(User::STATUS_SUSPENDED, $this->nurse->fresh()->status);
        $this->assertSame('resolved', $report->fresh()->status);
        $this->actingAs($this->nurse->fresh())->get('/forum')->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.moderation.users.suspend', $this->nurse))->assertSessionHasErrors('user');
    }

    public function test_a_report_can_be_closed_with_no_action(): void
    {
        $thread = $this->thread();
        $report = ForumReport::create(['thread_id' => $thread->id, 'reporter_id' => $this->nurse->id, 'reason' => 'Not sure', 'status' => 'open']);

        $this->actingAs($this->admin)->post(route('admin.moderation.reports.resolve', $report));

        $this->assertSame('resolved', $report->fresh()->status);
        $this->assertSame('open', $thread->fresh()->status);
    }
}
