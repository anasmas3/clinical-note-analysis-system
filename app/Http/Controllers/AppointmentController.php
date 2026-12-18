<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Services\AppointmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Schedule and appointments for staff (SDD screen 22, FR-48, FR-50 to FR-52).
 * A doctor sees and manages their own appointments; the admin sees everyone's.
 */
class AppointmentController extends Controller
{
    public function __construct(private AppointmentService $booking) {}

    /** FR-52: the list, upcoming first, with cancel, completed and no-show. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $when = in_array($request->query('when'), ['upcoming', 'past', 'all'], true) ? $request->query('when') : 'upcoming';
        $status = in_array($request->query('status'), Appointment::STATUSES, true) ? $request->query('status') : null;

        $query = Appointment::with(['doctor', 'patient', 'patientUser.patientRecord'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('doctor_id', $user->id))
            ->when($status, fn ($q) => $q->where('status', $status));

        match ($when) {
            'upcoming' => $query->where('status', '!=', 'cancelled')->where(fn ($q) => $q
                ->whereDate('appt_date', '>', today())
                ->orWhere(fn ($q) => $q->whereDate('appt_date', today())->where('start_time', '>', now()->format('H:i:s')))),
            'past' => $query->past(),
            default => null,
        };
        $when === 'upcoming'
            ? $query->orderBy('appt_date')->orderBy('start_time')
            : $query->orderByDesc('appt_date')->orderByDesc('start_time');

        // Visits that have started but are still "confirmed" need marking (FR-52)
        $toMark = Appointment::past()->where('status', 'confirmed')
            ->when(! $user->isAdmin(), fn ($q) => $q->where('doctor_id', $user->id))->count();

        return view('appointments.index', [
            'appointments' => $query->paginate(20)->withQueryString(),
            'when' => $when,
            'status' => $status,
            'toMark' => $toMark,
        ]);
    }

    /**
     * FR-50: book for a patient who calls or walks in. The page reloads with the free
     * times once a doctor and a date are chosen.
     */
    public function create(Request $request): View
    {
        $user = $request->user();
        $doctors = $this->booking->doctors();
        $doctor = $user->isAdmin() ? $doctors->firstWhere('id', $request->integer('doctor')) : $user;
        $date = AppointmentService::bookableDate($request->query('date'));

        return view('appointments.create', [
            'doctors' => $doctors,
            'doctor' => $doctor,
            'date' => $date,
            'slots' => $doctor && $date ? $this->booking->freeSlots($doctor, $date) : [],
            'who' => (string) $request->query('who', old('who', '')),
            'accounts' => User::where('role_id', Role::idFor(Role::PATIENT))->where('status', User::STATUS_ACTIVE)
                ->with('patientRecord')->orderBy('full_name')->get(),
            'records' => Patient::whereNull('user_id')->orderBy('last_name')->orderBy('first_name')->get(),
            'hasHours' => $doctor ? $doctor->schedules()->exists() : false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'who' => ['required', 'regex:/^(user|patient):\d+$/'],
            'doctor' => [Rule::requiredIf($user->isAdmin()), 'nullable', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'who.required' => 'Choose the patient.',
            'time.required' => 'Choose a free time.',
            'reason.required' => 'Enter the reason for the visit.',
        ]);

        $doctor = $user->isAdmin() ? $this->booking->doctors()->firstWhere('id', (int) $data['doctor']) : $user;
        abort_unless($doctor, 422, 'Choose a doctor.');

        [$kind, $id] = explode(':', $data['who']);
        $patientUser = $kind === 'user' ? User::where('role_id', Role::idFor(Role::PATIENT))->findOrFail($id) : null;
        $patient = $kind === 'patient' ? Patient::findOrFail($id) : null;

        $appointment = $this->booking->book($doctor, Carbon::parse($data['date']), $data['time'], $data['reason'], $user, $patientUser, $patient);

        return redirect()->route('appointments.index')
            ->with('status', 'Booked '.$appointment->patientName().' with '.$doctor->full_name.' on '.$appointment->when().'.');
    }

    /** FR-51: staff can cancel at any time. */
    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeStaff($request->user(), $appointment);
        $this->booking->cancel($appointment, $request->user());

        return back()->with('status', 'Cancelled the appointment of '.$appointment->patientName().' on '.$appointment->when().'. Let the patient know.');
    }

    /** FR-52: completed or no-show. */
    public function setStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeStaff($request->user(), $appointment);
        $status = $request->validate(['status' => ['required', Rule::in(['completed', 'no_show'])]])['status'];
        $this->booking->setStatus($appointment, $status);

        return back()->with('status', 'Marked the appointment of '.$appointment->patientName().' as '.strtolower($appointment->statusLabel()).'.');
    }

    /** FR-48: the doctor's weekly hours and appointment length. */
    public function schedule(Request $request): View
    {
        $hours = $request->user()->schedules()->orderBy('start_time')->get()->keyBy('day_of_week');

        return view('appointments.schedule', [
            'hours' => $hours,
            'slotMinutes' => $hours->first()->slot_minutes ?? 20,
            'upcoming' => $request->user()->doctorAppointments()->upcoming()->count(),
        ]);
    }

    public function saveSchedule(Request $request): RedirectResponse
    {
        $rules = ['slot_minutes' => ['required', 'integer', Rule::in(AppointmentService::SLOT_LENGTHS)], 'days' => ['array']];
        foreach (array_keys(DoctorSchedule::DAYS) as $day) {
            $rules["days.$day.on"] = ['nullable', 'boolean'];
            $rules["days.$day.start"] = ["required_if_accepted:days.$day.on", 'nullable', 'date_format:H:i'];
            $rules["days.$day.end"] = ["required_if_accepted:days.$day.on", 'nullable', 'date_format:H:i'];
        }
        $data = $request->validate($rules, [
            'days.*.start.required_if_accepted' => 'Enter a start time for each working day.',
            'days.*.end.required_if_accepted' => 'Enter an end time for each working day.',
            'days.*.*.date_format' => 'Enter times as hours and minutes, such as 09:30.',
        ]);

        $days = [];
        foreach ($data['days'] ?? [] as $day => $row) {
            if (empty($row['on'])) {
                continue;
            }
            $minutes = Carbon::parse($row['start'])->diffInMinutes(Carbon::parse($row['end']), false);
            if ($minutes < $data['slot_minutes']) {
                return back()->withInput()->withErrors(["days.$day.end" => 'On '.DoctorSchedule::DAYS[$day].', the end time must be at least one appointment length after the start time.']);
            }
            $days[(int) $day] = [$row['start'], $row['end']];
        }

        $this->booking->saveSchedule($request->user(), $days, (int) $data['slot_minutes']);

        return redirect()->route('schedule')->with('status', $days === []
            ? 'Saved. You have no working hours, so patients cannot book with you.'
            : 'Saved your working hours. Patients can book the free times from now on.');
    }

    private function authorizeStaff(User $user, Appointment $appointment): void
    {
        abort_unless($user->isAdmin() || $appointment->doctor_id === $user->id, 403);
    }

}
