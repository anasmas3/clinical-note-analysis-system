<?php

namespace Database\Seeders;

use App\Analysis\NoteAnalyzer;
use App\Models\ClinicalNote;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The prototype's six sample notes (texts in data/notes, from mock-data.js).
 * Each note is saved as a draft and then analysed by the real engine, so
 * every finding, vital sign and alert in the demo comes from the note text. The prototype's NOTE-007 was only a
 * "failed analysis" placeholder, not a note, so it is left out.
 */
class NoteSeeder extends Seeder
{
    public const NOTES = [
        // file, patient MRN, author email, note type, written at
        ['note-001.txt', '240891', 'sarah.mitchell@hospital.demo', 'progress', '2025-01-12 10:30:00'],
        ['note-002.txt', '241234', 'emily.chen@hospital.demo', 'progress', '2025-01-13 14:20:00'],
        ['note-003.txt', '250056', 'james.rodriguez@hospital.demo', 'admission', '2025-01-14 02:15:00'],
        ['note-004.txt', '240445', 'sarah.mitchell@hospital.demo', 'progress', '2025-01-14 09:00:00'],
        ['note-005.txt', '250102', 'lisa.park@hospital.demo', 'nursing', '2025-01-14 11:30:00'],
        ['note-006.txt', '240667', 'sarah.mitchell@hospital.demo', 'progress', '2025-01-14 13:45:00'],
    ];

    public function run(NoteAnalyzer $analyzer): void
    {
        foreach (self::NOTES as [$file, $mrn, $email, $type, $at]) {
            $patientId = Patient::where('mrn', $mrn)->value('id');
            $text = file_get_contents(__DIR__.'/data/notes/'.$file);

            $note = ClinicalNote::firstOrNew(['patient_id' => $patientId, 'created_at' => $at]);
            $note->forceFill([
                'author_id' => User::where('email', $email)->value('id'),
                'note_type' => $type,
                'raw_text' => rtrim($text),
                'status' => ClinicalNote::STATUS_DRAFT,
                'created_at' => $at,
                'updated_at' => $at,
            ])->save();

            $analyzer->analyze($note->fresh('patient.allergies'));
        }
    }
}
