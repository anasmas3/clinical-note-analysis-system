<?php

namespace Database\Seeders;

use App\Models\AnalysisFeedback;
use App\Models\ClinicalNote;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The prototype's four demo ratings (mock-data.js "feedback", FR-34), so the
 * Feedback Review and Analytics pages have something to show. One is a low
 * rating whose comment names the two words the dictionary leaves out on
 * purpose (Salbutamol, Panadol) for the "Add to dictionary" demo.
 */
class FeedbackSeeder extends Seeder
{
    private const RATINGS = [
        // note (index in NoteSeeder::NOTES), rater email, accuracy, usefulness, comment, rated at
        [0, 'sarah.mitchell@hospital.demo', 5, 5, 'Recognised all the chronic diagnoses and the negated chest pain without false alerts. The mother\'s breast cancer was correctly kept as family history.', '2025-01-12 11:30:00'],
        [1, 'emily.chen@hospital.demo', 4, 5, 'The chronic NSAID use next to the cardiac findings was helpful to see.', '2025-01-13 15:00:00'],
        [2, 'james.rodriguez@hospital.demo', 5, 5, 'The critical alerts for appendicitis and peritonitis were immediately visible.', '2025-01-14 08:00:00'],
        [1, 'james.rodriguez@hospital.demo', 2, 2, 'Missed the inhaler and the Egyptian brand name of paracetamol (Salbutamol, Panadol).', '2025-01-15 11:20:00'],
    ];

    public function run(): void
    {
        foreach (self::RATINGS as [$index, $email, $accuracy, $usefulness, $comment, $at]) {
            [, $mrn, , , $writtenAt] = NoteSeeder::NOTES[$index];
            $note = ClinicalNote::where('patient_id', Patient::where('mrn', $mrn)->value('id'))->where('created_at', $writtenAt)->first();
            $user = User::where('email', $email)->first();
            if (! $note || ! $user) {
                continue;
            }

            $feedback = AnalysisFeedback::firstOrNew(['note_id' => $note->id, 'user_id' => $user->id]);
            $feedback->forceFill([
                'accuracy_rating' => $accuracy,
                'usefulness_rating' => $usefulness,
                'comment' => $comment,
                'created_at' => $at,
            ])->save();
        }
    }
}
