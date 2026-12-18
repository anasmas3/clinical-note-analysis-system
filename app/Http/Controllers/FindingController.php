<?php

namespace App\Http\Controllers;

use App\Analysis\SectionDetector;
use App\Models\ClinicalNote;
use App\Models\ExtractedEntity;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * FR-31: the Doctor confirms, edits, deletes or adds findings on the review
 * page. Any change sends a reviewed note back to "analyzed", so the review
 * is saved again.
 */
class FindingController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function confirm(Request $request, ExtractedEntity $finding): RedirectResponse
    {
        $finding->update(['verified_by' => $request->user()->id]);
        $this->audit->log('verify', $finding);

        return $this->back($finding, 'Finding "'.$finding->entity_text.'" confirmed.');
    }

    public function update(Request $request, ExtractedEntity $finding): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(ExtractedEntity::CATEGORIES)],
            'is_negated' => ['boolean'],
            'value' => ['nullable', 'string', 'max:50'],
            'unit' => ['nullable', 'string', 'max:20'],
            'frequency' => ['nullable', 'string', 'max:30'],
        ]);

        $finding->update($data + ['is_negated' => false, 'verified_by' => $request->user()->id]);
        $this->audit->log('update', $finding);

        return $this->back($finding, 'Finding "'.$finding->entity_text.'" updated.');
    }

    public function destroy(ExtractedEntity $finding): RedirectResponse
    {
        $this->audit->log('delete', $finding);
        $finding->delete();

        return $this->back($finding, 'Finding "'.$finding->entity_text.'" removed.');
    }

    /** A finding CNAS missed: the text must appear in the note, so it can be highlighted. */
    public function store(Request $request, ClinicalNote $note, SectionDetector $sections): RedirectResponse
    {
        $data = $request->validate([
            'entity_text' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(ExtractedEntity::CATEGORIES)],
            'is_negated' => ['boolean'],
        ]);

        $start = $this->freePosition($note, trim($data['entity_text']));
        if ($start === null) {
            return back()->withInput()->withErrors(['entity_text' => 'Copy the words exactly as they are written in the note. "'
                .trim($data['entity_text']).'" was not found, or every place it appears is already a finding.']);
        }

        $length = strlen(trim($data['entity_text']));
        $finding = $note->entities()->create([
            'entity_text' => substr($note->raw_text, $start, $length),
            'category' => $data['category'],
            'section' => SectionDetector::at($sections->detect($note->raw_text), $start)['section'],
            'start_pos' => $start,
            'end_pos' => $start + $length,
            'is_negated' => $data['is_negated'] ?? false,
            'source' => 'rules',
            'confidence' => 1,
            'verified_by' => $request->user()->id,
        ]);
        $this->audit->log('create', $finding);

        return $this->back($finding, 'Finding "'.$finding->entity_text.'" added.');
    }

    /** The first place the text appears (any case) that no finding covers yet. */
    private function freePosition(ClinicalNote $note, string $text): ?int
    {
        $taken = $note->entities()->get(['start_pos', 'end_pos']);
        $offset = 0;
        while (($start = stripos($note->raw_text, $text, $offset)) !== false) {
            $end = $start + strlen($text);
            if (! $taken->contains(fn ($e) => $start < $e->end_pos && $end > $e->start_pos)) {
                return $start;
            }
            $offset = $start + 1;
        }

        return null;
    }

    private function back(ExtractedEntity $finding, string $message): RedirectResponse
    {
        $note = $finding->note;
        if ($note->status === ClinicalNote::STATUS_REVIEWED) {
            $note->update(['status' => ClinicalNote::STATUS_ANALYZED]);
        }

        return redirect()->route('notes.review', $note)->with('status', $message);
    }
}
