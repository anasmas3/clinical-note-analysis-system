<?php

namespace App\Http\Controllers;

use App\Analysis\NoteAnalyzer;
use App\Analysis\SectionDetector;
use App\Models\Appointment;
use App\Models\ClinicalNote;
use App\Models\NoteFile;
use App\Models\Patient;
use App\Services\AuditLogger;
use App\Services\DocumentReader;
use App\Services\OcrService;
use App\Services\SettingsService;
use App\Support\NoteHighlighter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Notes (SDD screens 6-8): write or upload a note, check OCR text, edit,
 * and the review page. Every note is saved before it is analysed (FR-19).
 */
class NoteController extends Controller
{
    /** Uploaded files go to the private disk, outside the public folder (FR-17). */
    private const DISK = 'local';

    public function __construct(
        private AuditLogger $audit,
        private NoteAnalyzer $analyzer,
        private SettingsService $settings,
    ) {}

    public function create(Request $request, OcrService $ocr): View
    {
        // FR-52: a doctor can start the note from an appointment with a linked patient
        $appointment = $request->filled('appointment') ? $this->appointmentFor($request, $request->integer('appointment')) : null;

        return view('notes.create', [
            'patients' => Patient::orderBy('last_name')->orderBy('first_name')->get(),
            'selected' => $appointment?->patient_id ?? ($request->integer('patient') ?: null),
            'appointment' => $appointment,
            'ocrAvailable' => $ocr->isAvailable(),
            'maxMb' => $this->settings->int('max_upload_mb'),
            'fileTypes' => $this->settings->allowedFileTypes(),
            'fileTypesSentence' => $this->settings->fileTypesSentence(),
        ]);
    }

    /** FR-14 to FR-16: a typed note or an uploaded file. A scan goes to the OCR check first. */
    public function store(Request $request, DocumentReader $reader, OcrService $ocr): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'note_type' => ['required', Rule::in(ClinicalNote::TYPES)],
            'input' => ['required', Rule::in(['typed', 'upload'])],
            'appointment_id' => ['nullable', 'integer'],
            'raw_text' => ['required_if:input,typed', 'nullable', 'string', 'max:100000'],
            'file' => ['required_if:input,upload', 'nullable', 'file',
                'max:'.($this->settings->int('max_upload_mb') * 1024),
                'mimes:'.implode(',', $this->settings->allowedFileTypes())],
        ], [
            'raw_text.required_if' => 'Type the note, or choose "Upload a file".',
            'file.required_if' => 'Choose a file to upload.',
            'file.max' => 'The file is larger than '.$this->settings->int('max_upload_mb').' MB.',
            'file.mimes' => 'Upload '.$this->settings->fileTypesSentence().'.',
        ]);

        if (! empty($data['appointment_id'])) {
            $appointment = $this->appointmentFor($request, (int) $data['appointment_id']);
            if ($appointment->patient_id !== (int) $data['patient_id']) {
                return back()->withInput()->withErrors(['patient_id' => 'This note is for the appointment of '.$appointment->patientName().'. Choose that patient.']);
            }
        }

        $file = $data['input'] === 'upload' ? $request->file('file') : null;
        $ocrResult = null;

        try {
            if ($file && DocumentReader::isImage($file)) {
                $ocrResult = $ocr->read($file->getRealPath());   // throws "OCR is not available" when off
                $text = $ocrResult['text'] !== '' ? $ocrResult['text'] : ' ';
            } else {
                $text = $file ? $reader->read($file) : trim($data['raw_text']);
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        }

        $note = DB::transaction(function () use ($request, $data, $text, $file, $ocrResult) {
            $note = ClinicalNote::create([
                'patient_id' => $data['patient_id'],
                'author_id' => $request->user()->id,
                'note_type' => $data['note_type'],
                'appointment_id' => $data['appointment_id'] ?? null,
                'raw_text' => $text,
                'status' => ClinicalNote::STATUS_DRAFT,
            ]);

            if ($file) {
                $note->files()->create([
                    'original_name' => mb_strimwidth($file->getClientOriginalName(), 0, 255),
                    'mime_type' => DocumentReader::mimeType($file),
                    'size_bytes' => $file->getSize(),
                    'stored_path' => $file->storeAs('notes', Str::random(40).'.'.$file->guessExtension(), self::DISK),
                    'ocr_used' => $ocrResult !== null,
                    'ocr_confidence' => $ocrResult['confidence'] ?? null,
                ]);
            }

            return $note;
        });
        $this->audit->log('create', $note);

        if ($ocrResult !== null) {
            return redirect()->route('notes.ocr', $note);
        }

        return $this->analyzeAndShow($note, 'Note saved and analysed.');
    }

    /** FR-16: show the recognised text and its confidence, so it can be corrected first. */
    public function ocr(ClinicalNote $note): View
    {
        $this->authorize('update', $note);
        $file = $note->files()->where('ocr_used', true)->latest('id')->firstOrFail();

        return view('notes.ocr', [
            'note' => $note->load('patient'),
            'file' => $file,
            'threshold' => $this->settings->int('ocr_review_threshold'),
        ]);
    }

    public function confirmOcr(Request $request, ClinicalNote $note): RedirectResponse
    {
        $this->authorize('update', $note);
        $data = $request->validate(['raw_text' => ['required', 'string', 'max:100000']],
            ['raw_text.required' => 'The note text is empty. Type what the scan says, or upload a clearer image.']);

        $note->update(['raw_text' => trim($data['raw_text'])]);
        $this->audit->log('update', $note);

        return $this->analyzeAndShow($note, 'Note text checked and analysed.');
    }

    public function edit(ClinicalNote $note): View
    {
        $this->authorize('update', $note);

        return view('notes.edit', ['note' => $note->load('patient')]);
    }

    /** FR-18: an edited note is analysed again; a reviewed note goes back to draft first. */
    public function update(Request $request, ClinicalNote $note): RedirectResponse
    {
        $this->authorize('update', $note);
        $data = $request->validate([
            'note_type' => ['required', Rule::in(ClinicalNote::TYPES)],
            'raw_text' => ['required', 'string', 'max:100000'],
        ]);

        $note->update(['note_type' => $data['note_type'], 'raw_text' => trim($data['raw_text']), 'status' => ClinicalNote::STATUS_DRAFT]);
        $this->audit->log('update', $note);

        return $this->analyzeAndShow($note, 'Note saved and analysed again. It needs a new review.');
    }

    /** FR-30: the note with its highlights, summary, findings and alerts. */
    public function review(Request $request, ClinicalNote $note, SectionDetector $sections): View
    {
        $note->load(['patient.allergies', 'author', 'files', 'alerts.acknowledgedBy', 'feedback.user', 'observations.author', 'entities' => fn ($q) => $q->with(['term', 'verifier'])->orderBy('start_pos')]);

        $hasMl = $note->entities->contains('source', 'ml');
        $view = $hasMl ? $request->query('view', 'rules') : 'rules';
        $view = in_array($view, ['rules', 'ml', 'both'], true) ? $view : 'rules';
        $shown = $note->entities->filter(fn ($e) => $view === 'both' || $e->source === $view);
        $noteSections = $sections->detect($note->raw_text);

        $this->audit->log('view', $note);

        return view('notes.review', [
            'note' => $note,
            'findings' => $shown,
            'highlighted' => NoteHighlighter::render($note->raw_text, $shown, $noteSections),
            'contexts' => NoteHighlighter::contexts($note->raw_text, $shown, $noteSections),
            'hasMl' => $hasMl,
            'view' => $view,
            'canReview' => $request->user()->can('review', $note),
            'canEdit' => $request->user()->can('update', $note),
            'myRating' => $note->feedback->firstWhere('user_id', $request->user()->id),
        ]);
    }

    /** FR-31: the Doctor has checked the findings; the note becomes "reviewed". */
    public function saveReview(ClinicalNote $note): RedirectResponse
    {
        if ($note->status !== ClinicalNote::STATUS_ANALYZED) {
            return back()->withErrors(['review' => 'Only an analysed note can be marked as reviewed.']);
        }
        $note->update(['status' => ClinicalNote::STATUS_REVIEWED]);
        $this->audit->log('review', $note);

        return redirect()->route('notes.review', $note)->with('status', 'Review saved. The note is marked as reviewed.');
    }

    /** FR-19: run the analysis again after it failed. */
    public function retry(ClinicalNote $note): RedirectResponse
    {
        $this->authorize('update', $note);

        return $this->analyzeAndShow($note, 'Analysis finished.');
    }

    /** FR-17: only Doctors and Nurses (route middleware) can open uploaded files. */
    public function download(ClinicalNote $note, NoteFile $file): StreamedResponse
    {
        abort_unless(Storage::disk(self::DISK)->exists($file->stored_path), 404);
        $this->audit->log('view', $file);

        return Storage::disk(self::DISK)->response($file->stored_path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function analyzeAndShow(ClinicalNote $note, string $message): RedirectResponse
    {
        try {
            $this->analyzer->analyze($note);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('notes.review', $note)->withErrors([
                'analysis' => 'The note is saved, but the analysis failed. Use "Retry analysis" to try again.',
            ]);
        }

        return redirect()->route('notes.review', $note)->with('status', $message);
    }

    /** The doctor's own appointment, with a linked patient, that a note can start from (FR-52). */
    private function appointmentFor(Request $request, int $id): Appointment
    {
        $appointment = Appointment::with(['patient', 'patientUser'])->where('doctor_id', $request->user()->id)->findOrFail($id);
        abort_unless($appointment->patient_id && $appointment->status !== 'cancelled', 404);

        return $appointment;
    }
}
