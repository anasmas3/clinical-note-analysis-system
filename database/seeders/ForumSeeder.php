<?php

namespace Database\Seeders;

use App\Models\ForumThread;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The prototype's forum threads and replies (mock-data.js forumThreads / forumPosts).
 * A thread's first post becomes its body; "closed" becomes "locked" (SDD statuses).
 */
class ForumSeeder extends Seeder
{
    public function run(): void
    {
        $id = fn (string $email) => User::where('email', $email)->value('id');
        $sarah = $id('sarah.mitchell@hospital.demo');
        $emily = $id('emily.chen@hospital.demo');
        $james = $id('james.rodriguez@hospital.demo');
        $lisa = $id('lisa.park@hospital.demo');

        $threads = [
            [$sarah, 'Standardizing clinical note documentation for higher NLP extraction fidelity', 'open', '2025-01-10 09:00:00',
                "Colleagues, I wanted to open a discussion on standardizing our note headers and negation conventions to improve entity parsing accuracy.\n\nRecommended practices based on our recent audits:\n1. Consistently employ uppercase section headers (e.g., CHIEF COMPLAINT, PAST MEDICAL HISTORY, MEDICATIONS)\n2. Detail dosage, route, frequency, and duration for every pharmaceutical entity\n3. Use explicit negation terms (\"Patient denies chest pain\" rather than ambiguous dashes)\n4. Clearly segregate maternal/paternal diagnoses from the personal medical history\n\nWhat other patterns have colleagues observed?",
                [
                    [$emily, 'Strongly endorse these guidelines. In cardiology, temporal qualification ("substernal pressure on exertion for 3 weeks, resolving with rest") prevents false positives for acute unheralded myocardial infarction. We should also agree on standard lab unit notations.', '2025-01-10 10:15:00', null],
                    [$james, 'From the nursing and triage perspective, standardized templates built directly into the note editor or upload screen would streamline compliance. Looking forward to Phase 2 template integrations.', '2025-01-10 14:30:00', '2025-01-10 14:40:00'],
                ]],
            [$emily, 'Interpreting NLP confidence scores below 85%: when should clinicians intervene?', 'open', '2025-01-11 14:30:00',
                'I noticed our model flags confidence below 80% as "Needs Review". Should we set higher thresholds (e.g. 85%) for critical oncologic and cardiac diagnoses?', []],
            [$james, 'Feature discussion: batch upload and bulk validation for triage nursing notes', 'open', '2025-01-08 11:00:00',
                'In acute care settings, processing up to 20 triage notes simultaneously with automatic flagging would save significant time.', []],
            [$sarah, 'Proper handling of family history vs patient diagnoses in NLP summaries', 'open', '2025-01-05 16:20:00',
                'Crucial verification point: ensure maternal breast cancer is not misclassified as the primary patient active diagnosis.', []],
            [$lisa, 'Quality review template sharing: monthly departmental audits', 'locked', '2025-01-03 10:00:00',
                'Here is a standardized template for export to CSV/PDF summarizing monthly documentation reviews.', []],
        ];

        foreach ($threads as [$author, $title, $status, $at, $body, $posts]) {
            $thread = ForumThread::updateOrCreate(['title' => $title], [
                'author_id' => $author, 'body' => $body, 'status' => $status, 'created_at' => $at,
            ]);

            $thread->posts()->delete();
            foreach ($posts as [$postAuthor, $postBody, $postAt, $editedAt]) {
                $thread->posts()->create([
                    'author_id' => $postAuthor, 'body' => $postBody, 'created_at' => $postAt, 'edited_at' => $editedAt,
                ]);
            }
        }
    }
}
