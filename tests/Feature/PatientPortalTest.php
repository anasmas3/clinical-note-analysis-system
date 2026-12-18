<?php

namespace Tests\Feature;

use App\Analysis\NoteAnalyzer;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\ClinicalNote;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

/**
 * FR-47: linking an account to its record after the ID card check, and FR-54: the
 * read-only records page. The prototype's linking checks: the tick is required, a
 * record links to one account only, and a new record gets a new MRN.
 */
class PatientPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private User $account;

    private Patient $record;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, DictionarySeeder::class]);
        $this->doctor = User::factory()->create(['full_name' => 'Dr. Sarah Mitchell']);
        $this->account = User::factory()->patient()->create(['full_name' => 'Jordan Taylor', 'national_id' => '29801011234567', 'date_of_birth' => '1998-01-01']);
        $this->record = Patient::factory()->create(['first_name' => 'Jordan', 'last_name' => 'Taylor', 'date_of_birth' => '1998-01-01', 'national_id' => null, 'gender' => 'male']);
    }

    private function link(User $as, array $fields = [])
    {
        // A browser sends every value as text
        $fields = array_map(fn ($v) => is_int($v) ? (string) $v : $v, $fields + ['record' => $this->record->id, 'id_checked' => '1']);

        return $this->actingAs($as)->post(route('patient-accounts.link.store', $this->account), $fields);
    }

    public function test_a_doctor_links_an_account_after_checking_the_id_card(): void
    {
        // A booking made before linking
        Appointment::create(['doctor_id' => $this->doctor->id, 'patient_user_id' => $this->account->id, 'appt_date' => now()->addDays(3)->toDateString(),
            'start_time' => '10:00:00', 'reason' => 'Check-up', 'booked_by' => $this->account->id]);

        $this->actingAs($this->doctor)->get(route('patient-accounts.index'))->assertOk()->assertSee('Jordan Taylor')->assertSee('Link record');
        $this->actingAs($this->doctor)->get(route('patient-accounts.link', $this->account))->assertOk()
            ->assertSee('29801011234567')->assertSee('MRN '.$this->record->mrn)->assertSee('Same date of birth.');

        $this->link($this->doctor, ['id_checked' => null])
            ->assertSessionHasErrors(['id_checked' => 'Check the national ID card in person and tick the box before linking.']);
        $this->assertNull($this->record->fresh()->user_id);

        $this->link($this->doctor)->assertRedirect(route('patient-accounts.index'))
            ->assertSessionHas('status', 'Linked Jordan Taylor to MRN '.$this->record->mrn.'. Their reviewed notes now show in their portal.');
        $this->record->refresh();
        $this->assertSame($this->account->id, $this->record->user_id);
        $this->assertSame('29801011234567', $this->record->national_id);
        $this->assertSame($this->record->id, Appointment::sole()->patient_id);

        // Who ticked it, and when, is in the audit log
        $log = AuditLog::where('action', 'link')->sole();
        $this->assertSame([$this->doctor->id, 'patients', $this->record->id], [$log->user_id, $log->table_name, $log->record_id]);

        // Linking again is refused
        $this->link($this->doctor)->assertSessionHasErrors(['record' => 'This account is already linked to MRN '.$this->record->mrn.'.']);
        $this->actingAs($this->doctor)->get(route('patient-accounts.link', $this->account))->assertRedirect();
    }

    public function test_a_record_links_to_one_account_only_and_must_match_the_id_card(): void
    {
        $admin = User::factory()->admin()->create();
        $someoneElse = User::factory()->patient()->create();
        $taken = Patient::factory()->create(['user_id' => $someoneElse->id, 'date_of_birth' => '1998-01-01']);
        $this->link($admin, ['record' => $taken->id])->assertSessionHasErrors(['record' => 'That record is already linked to another account. Choose another.']);

        $older = Patient::factory()->create(['date_of_birth' => '1960-02-02']);
        $this->link($admin, ['record' => 'other', 'other_record' => $older->id])->assertSessionHasErrors('record');
        $this->assertStringContainsString('has the date of birth 2 Feb 1960, but the account says 1 Jan 1998', session('errors')->first('record'));

        $wrongId = Patient::factory()->create(['date_of_birth' => '1998-01-01', 'national_id' => '29801019999999']);
        $this->link($admin, ['record' => $wrongId->id])
            ->assertSessionHasErrors(['record' => 'MRN '.$wrongId->mrn.' has a different national ID. Check the ID card and choose the right record.']);

        // Nurses and patients cannot link
        $this->link(User::factory()->nurse()->create())->assertForbidden();
        $this->link($this->account)->assertForbidden();

        // The admin can
        $this->link($admin)->assertSessionHasNoErrors();
        $this->assertSame($this->account->id, $this->record->fresh()->user_id);
    }

    public function test_a_new_record_is_made_for_a_first_time_patient(): void
    {
        $this->link($this->doctor, ['record' => 'new'])->assertSessionHasErrors(['gender' => 'Choose the gender for the new record.']);

        $this->link($this->doctor, ['record' => 'new', 'first_name' => 'Jordan', 'last_name' => 'Taylor', 'gender' => 'female', 'blood_type' => 'O+'])
            ->assertSessionHasNoErrors();
        $new = $this->account->fresh()->patientRecord;
        $this->assertNotSame($this->record->mrn, $new->mrn);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $new->mrn);
        $this->assertSame(['1998-01-01', 'female', 'O+', $this->doctor->id], [$new->date_of_birth->toDateString(), $new->gender, $new->blood_type, $new->created_by]);
    }

    public function test_the_portal_shows_bookings_only_until_the_account_is_linked(): void
    {
        $this->actingAs($this->account)->get(route('dashboard'))->assertOk()->assertSee('Not linked yet');
        $this->actingAs($this->account)->get(route('portal.records'))->assertOk()->assertSee('Your records are not linked yet')->assertDontSee('Download as PDF');
        $this->actingAs($this->account)->get(route('portal.records.pdf'))->assertNotFound();
        $this->actingAs($this->account)->get(route('portal.appointments'))->assertOk()->assertSee('No appointments coming up');
        $this->actingAs($this->account)->get(route('patients.index'))->assertForbidden();
    }

    public function test_a_linked_patient_sees_only_reviewed_notes_from_their_own_record(): void
    {
        $this->record->update(['user_id' => $this->account->id]);
        $this->record->allergies()->create(['substance' => 'penicillin', 'severity' => 'severe']);

        $reviewed = $this->note($this->record, "Hx of HTN, on amlodipine 5 mg daily. Denies chest pain. Mother had breast cancer. BP 150/95, HR 80.");
        $reviewed->update(['status' => ClinicalNote::STATUS_REVIEWED]);
        $notReviewed = $this->note($this->record, 'Type 2 diabetes. Metformin 500 mg twice daily.');
        $otherPatient = $this->note(Patient::factory()->create(), 'Asthma. Salbutamol inhaler.');
        $otherPatient->update(['status' => ClinicalNote::STATUS_REVIEWED]);

        $page = $this->actingAs($this->account)->get(route('portal.records'))->assertOk()
            ->assertSee('MRN')->assertSee($this->record->mrn)
            ->assertSee('Penicillin')->assertSee('Severe')
            ->assertSee('Amlodipine')->assertSee('5 mg daily')
            ->assertSee('Hypertension')
            ->assertSee('Blood pressure: <strong>150/95 mmHg</strong>', false)->assertSee('Outside the normal range')
            ->assertSee('Visit note, '.$reviewed->created_at->format('j F Y').', by Dr. Sarah Mitchell');

        // Not reviewed yet, another patient's, denied and family findings: none of them
        foreach (['Metformin', 'diabetes', 'Asthma', 'Salbutamol', 'chest pain', 'breast cancer'] as $hidden) {
            $page->assertDontSee($hidden);
        }

        $pdf = $this->actingAs($this->account)->get(route('portal.records.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $text = (new Parser)->parseContent($pdf->getContent())->getText();
        $this->assertStringContainsString('Amlodipine 5 mg daily', $text);
        $this->assertStringContainsString('Penicillin (severe)', $text);
        $this->assertStringNotContainsString('Metformin', $text);
        $this->assertSame(1, AuditLog::where('action', 'export')->count());

        $this->actingAs($this->account)->get(route('dashboard'))->assertSee('MRN '.$this->record->mrn)->assertSee('1 reviewed note');
    }

    private function note(Patient $patient, string $text): ClinicalNote
    {
        $note = ClinicalNote::create(['patient_id' => $patient->id, 'author_id' => $this->doctor->id, 'note_type' => 'progress', 'raw_text' => $text]);
        app(NoteAnalyzer::class)->analyze($note->load('patient.allergies'));

        return $note->fresh();
    }
}
