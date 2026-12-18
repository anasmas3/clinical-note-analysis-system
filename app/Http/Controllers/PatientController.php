<?php

namespace App\Http\Controllers;

use App\Models\Allergy;
use App\Models\Patient;
use App\Services\AuditLogger;
use App\Services\ReportBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Patient list, profile and record (SDD screens 4-5, FR-13). Doctors and
 * Nurses create and update records; records are never deleted (SDD 4).
 */
class PatientController extends Controller
{
    public const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $patients = Patient::query()
            ->withCount(['allergies', 'alerts as open_alerts_count' => fn ($a) => $a->whereNull('acknowledged_at')])
            ->withMax('notes', 'created_at')
            ->when($q !== '', fn ($query) => $query->search($q))
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(15)->withQueryString();

        return view('patients.index', compact('patients', 'q'));
    }

    public function create(): View
    {
        return view('patients.form', ['patient' => new Patient]);
    }

    public function store(Request $request): RedirectResponse
    {
        $patient = Patient::create($this->validated($request) + [
            'mrn' => Patient::newMrn(),
            'created_by' => $request->user()->id,
        ]);
        $this->audit->log('create', $patient);

        return redirect()->route('patients.show', $patient)
            ->with('status', 'Patient record created with MRN '.$patient->mrn.'.');
    }

    public function show(Patient $patient): View
    {
        $patient->load(['allergies', 'creator']);
        $notes = $patient->notes()
            ->with([
                'author',
                'observations.author',
                'entities' => fn ($q) => $q->with('term')->where('is_negated', false)
                    ->whereIn('category', ['diagnosis', 'history', 'medication', 'treatment_plan'])->orderBy('start_pos'),
            ])
            ->withCount(['alerts as open_alerts_count' => fn ($a) => $a->whereNull('acknowledged_at')])
            ->latest('created_at')->get();
        $alerts = $patient->alerts()->open()->with('note')->mostSevereFirst()->get();
        $vitals = $patient->vitalSigns()->orderBy('recorded_at')->get();
        $this->audit->log('view', $patient);

        return view('patients.show', [
            'patient' => $patient,
            'notes' => $notes,
            'alerts' => $alerts,
            'latestVitals' => $vitals->groupBy('type')->map->last(),
            'chart' => $this->vitalsChart($vitals),
        ]);
    }

    /**
     * FR-37: the vital-signs chart, one point per note date. Blood pressure, heart rate
     * and oxygen share one scale; temperature and glucose are in the latest values list.
     *
     * @return array{labels: list<string>, series: array<string, list<?float>>}
     */
    private function vitalsChart(Collection $vitals): array
    {
        $byDate = $vitals->groupBy(fn ($v) => $v->recorded_at->format('Y-m-d H:i'));
        $series = ['Systolic BP' => [], 'Diastolic BP' => [], 'Heart rate' => [], 'SpO2 %' => []];
        foreach ($byDate as $group) {
            $measures = $group->reduce(fn ($all, $v) => $all + ReportBuilder::measuresOf($v), []);
            $series['Systolic BP'][] = $measures['Systolic BP (mmHg)'] ?? null;
            $series['Diastolic BP'][] = $measures['Diastolic BP (mmHg)'] ?? null;
            $series['Heart rate'][] = $measures['Heart rate (bpm)'] ?? null;
            $series['SpO2 %'][] = $measures['SpO2 (%)'] ?? null;
        }

        return [
            'labels' => $byDate->keys()->map(fn ($d) => Carbon::parse($d)->format('j M y'))->all(),
            'series' => array_filter($series, fn ($values) => array_filter($values, fn ($v) => $v !== null)),
        ];
    }

    public function edit(Patient $patient): View
    {
        return view('patients.form', compact('patient'));
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        $patient->update($this->validated($request));
        $this->audit->log('update', $patient);

        return redirect()->route('patients.show', $patient)->with('status', 'Patient record saved.');
    }

    public function addAllergy(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'substance' => ['required', 'string', 'max:100',
                Rule::unique('allergies')->where('patient_id', $patient->id)],
            'severity' => ['required', Rule::in(Allergy::SEVERITIES)],
        ], ['substance.unique' => 'This allergy is already on the record.']);

        $allergy = $patient->allergies()->create($data);
        $this->audit->log('create', $allergy);

        return back()->with('status', 'Allergy to '.$allergy->substance.' added. New notes are checked against it.');
    }

    public function removeAllergy(Patient $patient, Allergy $allergy): RedirectResponse
    {
        $this->audit->log('delete', $allergy);
        $allergy->delete();

        return back()->with('status', 'Allergy to '.$allergy->substance.' removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'blood_type' => ['nullable', Rule::in(self::BLOOD_TYPES)],
        ], [
            'date_of_birth.before_or_equal' => 'The date of birth cannot be in the future.',
        ]);
    }
}
