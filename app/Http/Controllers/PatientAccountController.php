<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Linking a patient's online account to their clinic record (FR-47, SDD 6.8).
 *
 * At the patient's visit a doctor or the admin looks at the national ID card and
 * ticks a box to say so. CNAS records who ticked it and when (audit log, action
 * "link"); it does not check the ID itself. Until linked, the portal shows bookings only.
 */
class PatientAccountController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $show = in_array($request->query('show'), ['unlinked', 'linked', 'all'], true) ? $request->query('show') : 'unlinked';

        $accounts = User::where('role_id', Role::idFor(Role::PATIENT))
            ->with('patientRecord')
            ->when($show === 'unlinked', fn ($w) => $w->doesntHave('patientRecord'))
            ->when($show === 'linked', fn ($w) => $w->has('patientRecord'))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w
                ->where('full_name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")
                ->orWhere('national_id', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))
            ->orderBy('full_name')
            ->paginate(20)->withQueryString();

        return view('patient-accounts.index', compact('accounts', 'q', 'show'));
    }

    public function linkForm(User $user): View|RedirectResponse
    {
        abort_unless($user->isPatient(), 404);
        if ($user->patientRecord) {
            return redirect()->route('patient-accounts.index', ['show' => 'linked'])
                ->with('status', $user->full_name.' is already linked to MRN '.$user->patientRecord->mrn.'.');
        }

        $unlinked = Patient::whereNull('user_id')->orderBy('last_name')->orderBy('first_name')->get();
        // Records that look like this person: same national ID, or same date of birth
        $matches = $unlinked->filter(fn (Patient $p) => ($p->national_id && $p->national_id === $user->national_id)
            || ($user->date_of_birth && $p->date_of_birth->isSameDay($user->date_of_birth)));

        return view('patient-accounts.link', [
            'account' => $user,
            'matches' => $matches->values(),
            'others' => $unlinked->diff($matches)->values(),
            'nameParts' => [Str::beforeLast($user->full_name, ' ') ?: $user->full_name, Str::contains($user->full_name, ' ') ? Str::afterLast($user->full_name, ' ') : ''],
        ]);
    }

    public function link(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isPatient(), 404);
        $data = $request->validate([
            'record' => ['required', 'string'],
            'other_record' => ['required_if:record,other', 'nullable', 'integer'],
            'id_checked' => ['accepted'],
            'first_name' => ['required_if:record,new', 'nullable', 'string', 'max:60'],
            'last_name' => ['required_if:record,new', 'nullable', 'string', 'max:60'],
            'gender' => ['required_if:record,new', 'nullable', Rule::in(['female', 'male'])],
            'blood_type' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
        ], [
            'record.required' => 'Choose the patient\'s record, or create a new one.',
            'other_record.required_if' => 'Choose the record from the list.',
            'id_checked.accepted' => 'Check the national ID card in person and tick the box before linking.',
            'first_name.required_if' => 'Enter the first name for the new record.',
            'last_name.required_if' => 'Enter the last name for the new record.',
            'gender.required_if' => 'Choose the gender for the new record.',
        ]);

        if ($user->patientRecord) {
            throw ValidationException::withMessages(['record' => 'This account is already linked to MRN '.$user->patientRecord->mrn.'.']);
        }
        if (! $user->date_of_birth || ! $user->national_id) {
            throw ValidationException::withMessages(['record' => 'This account has no national ID or date of birth, so it cannot be checked against an ID card.']);
        }

        $patient = DB::transaction(function () use ($data, $user, $request) {
            if ($data['record'] === 'new') {
                $patient = Patient::create([
                    'mrn' => Patient::newMrn(),
                    'first_name' => trim($data['first_name']),
                    'last_name' => trim($data['last_name']),
                    'gender' => $data['gender'],
                    'date_of_birth' => $user->date_of_birth,
                    'blood_type' => $data['blood_type'] ?? null,
                    'created_by' => $request->user()->id,
                ]);
                $this->audit->log('create', $patient);
            } else {
                $patient = Patient::whereKey((int) ($data['record'] === 'other' ? $data['other_record'] : $data['record']))->lockForUpdate()->first();
                if (! $patient || $patient->user_id) {
                    throw ValidationException::withMessages(['record' => 'That record is already linked to another account. Choose another.']);
                }
                if ($patient->national_id && $patient->national_id !== $user->national_id) {
                    throw ValidationException::withMessages(['record' => 'MRN '.$patient->mrn.' has a different national ID. Check the ID card and choose the right record.']);
                }
                if (! $patient->date_of_birth->isSameDay($user->date_of_birth)) {
                    throw ValidationException::withMessages(['record' => 'MRN '.$patient->mrn.' has the date of birth '.$patient->date_of_birth->format('j M Y').', but the account says '.$user->date_of_birth->format('j M Y').'. Check the ID card and correct the record first.']);
                }
            }

            $other = Patient::where('national_id', $user->national_id)->whereKeyNot($patient->id)->first();
            if ($other) {
                throw ValidationException::withMessages(['record' => 'MRN '.$other->mrn.' already has this national ID. Link that record instead.']);
            }

            $patient->update(['user_id' => $user->id, 'national_id' => $user->national_id]);

            // Bookings made before linking now belong to the record too
            Appointment::where('patient_user_id', $user->id)->whereNull('patient_id')->update(['patient_id' => $patient->id]);

            return $patient;
        });

        $this->audit->log('link', $patient);

        return redirect($request->input('back') === 'appointments' ? route('appointments.index') : route('patient-accounts.index'))
            ->with('status', 'Linked '.$user->full_name.' to MRN '.$patient->mrn.'. Their reviewed notes now show in their portal.');
    }
}
