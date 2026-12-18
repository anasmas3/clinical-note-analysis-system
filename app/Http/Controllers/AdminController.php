<?php

namespace App\Http\Controllers;

use App\Analysis\NoteAnalyzer;
use App\Models\AuditLog;
use App\Models\ClinicalNote;
use App\Models\MedicalTerm;
use App\Models\Role;
use App\Models\TermSynonym;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\AuditLogger;
use App\Services\DictionaryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin pages (SDD screens 14, 15, 17, 19 and 21): user management (FR-03, FR-08),
 * note submissions (FR-09), analytics (FR-11), the dictionary (FR-35) and the
 * audit log (FR-12). Every route here has the role:admin middleware.
 */
class AdminController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    // ----- User management (FR-08) -----

    public function users(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_keys(Role::LABELS))],
            'status' => ['nullable', Rule::in(array_keys(User::STATUS_LABELS))],
        ]);

        $users = User::query()
            ->when($filters['q'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->whereHas('role', fn ($q) => $q->where('name', $role)))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            // Accounts waiting for approval first, then by name
            ->orderByRaw('status = ? desc', [User::STATUS_PENDING_APPROVAL])
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'filters' => $filters,
            'roles' => Role::orderBy('id')->get(),
            'pendingCount' => User::where('status', User::STATUS_PENDING_APPROVAL)->count(),
        ]);
    }

    /** FR-03: let a verified staff sign-up log in. */
    public function approve(User $user): RedirectResponse
    {
        abort_unless($user->status === User::STATUS_PENDING_APPROVAL, 422, 'Only accounts waiting for approval can be approved.');

        $user->approve();
        $this->audit->log('approve', $user);

        return back()->with('status', "{$user->full_name} can now log in.");
    }

    /** FR-08: turn down a sign-up. The account is removed (SDD 6.7: pending_approval -> end). */
    public function reject(User $user): RedirectResponse
    {
        abort_unless($user->status === User::STATUS_PENDING_APPROVAL, 422, 'Only accounts waiting for approval can be rejected.');

        $this->audit->log('reject', $user);
        $user->delete();

        return back()->with('status', "The sign-up of {$user->full_name} was rejected.");
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'You cannot suspend your own account.');
        abort_unless($user->status === User::STATUS_ACTIVE, 422, 'Only active accounts can be suspended.');

        $user->suspend();
        $this->audit->log('suspend', $user);

        return back()->with('status', "{$user->full_name} is suspended and can no longer log in.");
    }

    public function reactivate(User $user): RedirectResponse
    {
        abort_unless($user->status === User::STATUS_SUSPENDED, 422, 'Only suspended accounts can be reactivated.');

        $user->reactivate();
        $this->audit->log('reactivate', $user);

        return back()->with('status', "{$user->full_name} is active again.");
    }

    /** FR-08: change a staff member's role. Patient accounts keep the patient role. */
    public function changeRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in([Role::DOCTOR, Role::NURSE, Role::ADMIN])],
        ]);

        abort_if($user->is($request->user()), 422, 'You cannot change your own role.');
        abort_if($user->isPatient(), 422, 'Patient accounts cannot be given a staff role.');

        $user->update(['role_id' => Role::idFor($data['role'])]);
        $user->load('role');
        $this->audit->log('update', $user);

        return back()->with('status', "{$user->full_name} is now a {$user->role->label()}.");
    }

    // ----- Audit log (FR-12) -----

    // ----- Note submissions (FR-09) -----

    public function notes(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([ClinicalNote::STATUS_DRAFT, ClinicalNote::STATUS_ANALYZED, ClinicalNote::STATUS_REVIEWED, ClinicalNote::STATUS_FAILED])],
            'author' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $notes = ClinicalNote::with(['patient', 'author.role'])->withCount(['entities', 'files'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['author'] ?? null, fn ($q, $id) => $q->where('author_id', $id))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<', date('Y-m-d', strtotime($to.' +1 day'))))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.notes', [
            'notes' => $notes,
            'filters' => $filters,
            'counts' => ClinicalNote::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'authors' => User::whereHas('notes')->orderBy('full_name')->get(['id', 'full_name']),
        ]);
    }

    /** FR-09: run a failed analysis again. */
    public function retryNote(ClinicalNote $note, NoteAnalyzer $analyzer): RedirectResponse
    {
        // A draft may be a scan waiting for its OCR check, so only failed analyses are run here
        if ($note->status !== ClinicalNote::STATUS_FAILED) {
            return back()->withErrors(['retry' => "Note #{$note->id} did not fail, so there is nothing to retry."]);
        }

        try {
            $analyzer->analyze($note);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['retry' => "The analysis of note #{$note->id} failed again. The details are in the log file."]);
        }

        return back()->with('status', "Note #{$note->id} for {$note->patient->fullName()} was analysed again.");
    }

    // ----- Analytics (FR-11) -----

    public function analytics(Request $request, AnalyticsService $analytics): View
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], ['to.after_or_equal' => 'The end date must be on or after the start date.']);

        // Without dates: from the first note (or 30 days ago) until today
        $first = ClinicalNote::min('created_at');
        $from = CarbonImmutable::parse($data['from'] ?? ($first ?? now()->subDays(30)))->startOfDay();
        $to = CarbonImmutable::parse($data['to'] ?? now())->startOfDay();

        return view('admin.analytics', ['from' => $from, 'to' => $to] + $analytics->summary($from, $to));
    }

    // ----- Dictionary (SDD screen 19, FR-35) -----

    public function dictionary(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(MedicalTerm::CATEGORIES)],
        ]);

        $terms = MedicalTerm::with('synonyms')->withCount('entities')
            ->when($filters['q'] ?? null, fn ($q, $text) => $q->where(fn ($q) => $q
                ->where('term', 'like', "%{$text}%")
                ->orWhere('icd10_code', 'like', "{$text}%")
                ->orWhereHas('synonyms', fn ($q) => $q->where('synonym', 'like', "%{$text}%"))))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->orderBy('term')->paginate(25)->withQueryString();

        return view('admin.dictionary', [
            'terms' => $terms,
            'filters' => $filters,
            'total' => MedicalTerm::count(),
            'synonyms' => TermSynonym::count(),
        ]);
    }

    public function addTerm(Request $request, DictionaryService $dictionary): RedirectResponse
    {
        $data = $request->validate($this->termRules() + ['term' => ['required', 'string', 'max:150']]);
        if ($existing = $dictionary->find($data['term'])) {
            return back()->withInput()->withErrors(['term' => "\"{$data['term']}\" is already in the dictionary, as {$existing->term}."]);
        }
        $term = $dictionary->addTerm($data);

        return redirect()->route('admin.dictionary', ['q' => $term->term])->with('status', "\"{$term->term}\" was added. The next note analysed will find it.");
    }

    public function updateTerm(Request $request, MedicalTerm $term): RedirectResponse
    {
        $data = $request->validate($this->termRules());
        $term->update([
            'category' => $data['category'],
            'icd10_code' => ! empty($data['icd10_code']) ? strtoupper($data['icd10_code']) : null,
            'is_critical' => $request->boolean('is_critical'),
        ]);
        $this->audit->log('update', $term);

        return back()->with('status', "\"{$term->term}\" was updated. Notes analysed from now on use the change.");
    }

    public function addSynonym(Request $request, MedicalTerm $term, DictionaryService $dictionary): RedirectResponse
    {
        $data = $request->validate(['synonym' => ['required', 'string', 'max:100']]);
        if ($existing = $dictionary->find($data['synonym'])) {
            return back()->withErrors(['synonym' => "\"{$data['synonym']}\" is already in the dictionary, as {$existing->term}."]);
        }
        $dictionary->addSynonym($term, $data['synonym']);

        return back()->with('status', "\"{$data['synonym']}\" now also means {$term->term}.");
    }

    public function removeSynonym(TermSynonym $synonym, DictionaryService $dictionary): RedirectResponse
    {
        $dictionary->removeSynonym($synonym);

        return back()->with('status', "\"{$synonym->synonym}\" was removed.");
    }

    private function termRules(): array
    {
        return [
            'category' => ['required', Rule::in(MedicalTerm::CATEGORIES)],
            'icd10_code' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z][0-9][0-9A-Za-z](\.[0-9A-Za-z]{1,4})?$/'],
            'is_critical' => ['boolean'],
        ];
    }

    // ----- Audit log (FR-12) -----

    public function auditLog(Request $request): View
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:30'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $logs = AuditLog::with('user.role')
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<', date('Y-m-d', strtotime($to.' +1 day'))))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-log', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => User::orderBy('full_name')->get(['id', 'full_name']),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
