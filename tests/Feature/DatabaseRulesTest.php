<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\AnalysisFeedback;
use App\Models\Appointment;
use App\Models\ClinicalNote;
use App\Models\ExtractedEntity;
use App\Models\NoteFile;
use App\Models\Patient;
use App\Models\User;
use App\Models\VitalSign;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Rules the database itself enforces (SDD 4).
 */
class DatabaseRulesTest extends TestCase
{
    use RefreshDatabase;

    private function book(User $doctor, User $patient): Appointment
    {
        return Appointment::create([
            'doctor_id' => $doctor->id, 'patient_user_id' => $patient->id, 'booked_by' => $patient->id,
            'appt_date' => '2027-01-03', 'start_time' => '10:20:00', 'reason' => 'Check-up',
        ]);
    }

    public function test_the_same_slot_cannot_be_booked_twice(): void
    {
        $doctor = User::factory()->create();
        $this->book($doctor, User::factory()->patient()->create());

        $this->expectException(QueryException::class);
        $this->book($doctor, User::factory()->patient()->create());
    }

    public function test_a_cancelled_slot_can_be_booked_again_and_stays_in_history(): void
    {
        $doctor = User::factory()->create();
        $first = $this->book($doctor, User::factory()->patient()->create());
        $first->update(['status' => 'cancelled', 'slot_lock' => null, 'cancelled_at' => now()]);

        $second = $this->book($doctor, User::factory()->patient()->create());
        $second->update(['status' => 'cancelled', 'slot_lock' => null, 'cancelled_at' => now()]);
        $this->book($doctor, User::factory()->patient()->create());

        $this->assertSame(3, Appointment::count());
        $this->assertSame(1, Appointment::whereNotNull('slot_lock')->count());
    }

    public function test_deleting_a_note_deletes_its_files_and_results(): void
    {
        $patient = Patient::factory()->create();
        $doctor = User::factory()->create();
        $note = ClinicalNote::create([
            'patient_id' => $patient->id, 'author_id' => $doctor->id, 'note_type' => 'progress', 'raw_text' => 'BP 165/100.',
        ]);

        NoteFile::create(['note_id' => $note->id, 'original_name' => 'n.txt', 'mime_type' => 'text/plain', 'size_bytes' => 11, 'stored_path' => 'notes/x.txt']);
        ExtractedEntity::create(['note_id' => $note->id, 'entity_text' => 'BP 165/100', 'category' => 'vital', 'start_pos' => 0, 'end_pos' => 10]);
        VitalSign::create(['patient_id' => $patient->id, 'note_id' => $note->id, 'type' => 'bp', 'value' => '165/100', 'unit' => 'mmHg', 'is_abnormal' => true, 'recorded_by' => $doctor->id, 'recorded_at' => now()]);
        Alert::create(['note_id' => $note->id, 'patient_id' => $patient->id, 'alert_type' => 'high_bp', 'severity' => 'medium', 'message' => 'High blood pressure 165/100']);
        AnalysisFeedback::create(['note_id' => $note->id, 'user_id' => $doctor->id, 'accuracy_rating' => 4, 'usefulness_rating' => 5]);

        $note->delete();

        foreach ([NoteFile::class, ExtractedEntity::class, VitalSign::class, Alert::class, AnalysisFeedback::class] as $model) {
            $this->assertSame(0, $model::count(), $model);
        }
        $this->assertNotNull($patient->fresh(), 'the patient record stays');
    }

    public function test_one_rating_per_user_per_note(): void
    {
        $note = ClinicalNote::create([
            'patient_id' => Patient::factory()->create()->id, 'author_id' => ($user = User::factory()->create())->id,
            'note_type' => 'progress', 'raw_text' => 'x',
        ]);
        AnalysisFeedback::create(['note_id' => $note->id, 'user_id' => $user->id, 'accuracy_rating' => 4, 'usefulness_rating' => 4]);

        $this->expectException(QueryException::class);
        AnalysisFeedback::create(['note_id' => $note->id, 'user_id' => $user->id, 'accuracy_rating' => 1, 'usefulness_rating' => 1]);
    }

    public function test_a_patient_account_links_to_one_record_only(): void
    {
        $account = User::factory()->patient()->create();
        Patient::factory()->create(['user_id' => $account->id]);

        $this->assertNotNull($account->patientRecord);

        $this->expectException(QueryException::class);
        Patient::factory()->create(['user_id' => $account->id]);
    }

    public function test_new_mrn_is_six_digits_and_unused(): void
    {
        Patient::factory()->create(['mrn' => '123456']);

        $mrn = Patient::newMrn();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $mrn);
        $this->assertNotSame('123456', $mrn);
    }
}
