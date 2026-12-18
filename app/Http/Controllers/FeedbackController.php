<?php

namespace App\Http\Controllers;

use App\Models\AnalysisFeedback;
use App\Models\ClinicalNote;
use App\Models\ClinicianObservation;
use App\Models\MedicalTerm;
use App\Services\AuditLogger;
use App\Services\DictionaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Clinician input on an analysis and the Admin's feedback review (SDD screen 18):
 * ratings (FR-34), observations (FR-33) and "Add to dictionary" (FR-35).
 */
class FeedbackController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    /** FR-34: one rating per user per note; rating again changes it. */
    public function rate(Request $request, ClinicalNote $note): RedirectResponse
    {
        if (! in_array($note->status, [ClinicalNote::STATUS_ANALYZED, ClinicalNote::STATUS_REVIEWED], true)) {
            return back()->withErrors(['rating' => 'Only an analysed note can be rated.']);
        }

        $data = $request->validate([
            'accuracy_rating' => ['required', 'integer', 'between:1,5'],
            'usefulness_rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'accuracy_rating.required' => 'Choose 1 to 5 stars for accuracy.',
            'usefulness_rating.required' => 'Choose 1 to 5 stars for usefulness.',
        ]);

        $data['comment'] ??= null;   // an emptied comment box clears the old comment
        $feedback = AnalysisFeedback::updateOrCreate(
            ['note_id' => $note->id, 'user_id' => $request->user()->id],
            $data,
        );
        $this->audit->log($feedback->wasRecentlyCreated ? 'create' : 'update', $feedback);

        return redirect()->to(route('notes.review', $note).'#rating')
            ->with('status', $feedback->wasRecentlyCreated ? 'Thank you. Your rating is saved.' : 'Your rating is updated.');
    }

    /** FR-33: the Doctor's observations and recommendations, kept in the patient record. */
    public function observe(Request $request, ClinicalNote $note): RedirectResponse
    {
        $data = $request->validate([
            'observation' => ['required', 'string', 'max:2000'],
            'recommendation' => ['nullable', 'string', 'max:2000'],
        ], ['observation.required' => 'Write the observation first.']);

        $observation = $note->observations()->create($data + [
            'patient_id' => $note->patient_id,
            'author_id' => $request->user()->id,
        ]);
        $this->audit->log('create', $observation);

        return redirect()->to(route('notes.review', $note).'#observations')->with('status', 'Observation added to the patient record.');
    }

    /** Only the Doctor who wrote it removes an observation. */
    public function destroyObservation(Request $request, ClinicianObservation $observation): RedirectResponse
    {
        abort_unless($observation->author_id === $request->user()->id, 403);

        $this->audit->log('delete', $observation);
        $observation->delete();

        return redirect()->to(route('notes.review', $observation->note_id).'#observations')->with('status', 'Observation removed.');
    }

    /** SDD screen 18, FR-35: low ratings and the terms CNAS missed most often. */
    public function review(DictionaryService $dictionary): View
    {
        $ratings = AnalysisFeedback::query();

        return view('admin.feedback', [
            'total' => (clone $ratings)->count(),
            'avgAccuracy' => (clone $ratings)->avg('accuracy_rating'),
            'avgUsefulness' => (clone $ratings)->avg('usefulness_rating'),
            'lowRated' => AnalysisFeedback::with(['note.patient', 'user.role'])
                ->where(fn ($q) => $q->where('accuracy_rating', '<=', 2)->orWhere('usefulness_rating', '<=', 2))
                ->latest()->get(),
            'recent' => AnalysisFeedback::with(['note.patient', 'user'])->latest()->limit(10)->get(),
            'missed' => $dictionary->missedTerms(),
            'termNames' => MedicalTerm::orderBy('term')->pluck('term'),
        ]);
    }

    /** FR-35: "Add to dictionary", as a new term or as another name for a term CNAS knows. */
    public function addToDictionary(Request $request, DictionaryService $dictionary): RedirectResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:100'],
            'as' => ['required', Rule::in(['term', 'synonym'])],
            'category' => ['required_if:as,term', 'nullable', Rule::in(MedicalTerm::CATEGORIES)],
            'icd10_code' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z][0-9][0-9A-Za-z](\.[0-9A-Za-z]{1,4})?$/'],
            'is_critical' => ['boolean'],
            'of_term' => ['required_if:as,synonym', 'nullable', 'string', 'max:150'],
        ], [
            'icd10_code.regex' => 'Write the ICD-10 code like I10 or E11.9.',
            'of_term.required_if' => 'Choose which term this is another name for.',
        ]);

        $text = trim($data['text']);
        if ($existing = $dictionary->find($text)) {
            return back()->withErrors(['text' => "\"$text\" is already in the dictionary, as {$existing->term}."]);
        }

        if ($data['as'] === 'term') {
            $term = $dictionary->addTerm(['term' => $text] + $data);

            return back()->with('status', "\"{$term->term}\" was added to the dictionary. The next note analysed will find it.");
        }

        $term = MedicalTerm::whereRaw('LOWER(term) = ?', [mb_strtolower(trim($data['of_term']))])->first();
        if (! $term) {
            return back()->withInput()->withErrors(['of_term' => 'No term is called "'.$data['of_term'].'". Pick one from the list.']);
        }
        $dictionary->addSynonym($term, $text);

        return back()->with('status', "\"$text\" was added as another name for {$term->term}. The next note analysed will find it.");
    }
}
