<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\AppointmentService;
use App\Services\AuditLogger;
use App\Services\PatientRecordService;
use App\Services\ReportExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Patient portal (SDD screen 23, FR-49, FR-51, FR-54).
 *
 * Every query here starts from the logged-in account, never from an ID in the URL
 * (SDD 8.1, NFR-10), so a patient can only ever see their own bookings and record.
 */
class PortalController extends Controller
{
    public function __construct(private AppointmentService $booking) {}

    /** FR-49: choose a doctor and a date, then a free time. */
    public function book(Request $request): View
    {
        $doctors = $this->booking->doctors();
        $doctor = $doctors->firstWhere('id', $request->integer('doctor'));
        $date = AppointmentService::bookableDate($request->query('date'));

        return view('portal.book', [
            'doctors' => $doctors,
            'doctor' => $doctor,
            'date' => $date,
            'slots' => $doctor && $date ? $this->booking->freeSlots($doctor, $date) : [],
            'upcoming' => $this->booking->upcomingCount($request->user()),
        ]);
    }

    public function storeBooking(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'doctor' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'time.required' => 'Choose a free time.',
            'reason.required' => 'Enter the reason for your visit.',
        ]);

        $doctor = $this->booking->doctors()->firstWhere('id', (int) $data['doctor']);
        abort_unless($doctor, 422, 'Choose a doctor.');

        $user = $request->user();
        $appointment = $this->booking->book($doctor, Carbon::parse($data['date']), $data['time'], $data['reason'], $user, $user);

        return redirect()->route('portal.appointments')
            ->with('status', 'Confirmed: '.$appointment->when().' with '.$doctor->full_name.'.');
    }

    /** My appointments, newest first. */
    public function appointments(Request $request): View
    {
        $appointments = $request->user()->bookedAppointments()->with('doctor')
            ->orderByDesc('appt_date')->orderByDesc('start_time')->get();

        return view('portal.appointments', [
            'upcoming' => $appointments->filter(fn ($a) => $a->status === 'confirmed' && $a->startsAt()->isFuture())->sortBy(fn ($a) => $a->startsAt())->values(),
            'earlier' => $appointments->reject(fn ($a) => $a->status === 'confirmed' && $a->startsAt()->isFuture())->values(),
            'booking' => $this->booking,
        ]);
    }

    /** FR-51: up to 24 hours before. */
    public function cancel(Request $request, int $appointment): RedirectResponse
    {
        /** @var Appointment $appointment */
        $appointment = $request->user()->bookedAppointments()->findOrFail($appointment);
        $this->booking->cancel($appointment, $request->user());

        return back()->with('status', 'Cancelled your appointment on '.$appointment->when().'. The time is free for others now.');
    }

    /** FR-54: read-only record. Locked until the clinic links the account (FR-47). */
    public function records(Request $request, PatientRecordService $records): View
    {
        $patient = $request->user()->patientRecord;

        return view('portal.records', $patient ? $records->for($patient) : ['patient' => null]);
    }

    public function recordsPdf(Request $request, ReportExporter $exporter, AuditLogger $audit): Response
    {
        $patient = $request->user()->patientRecord;
        abort_unless($patient, 404);
        $audit->log('export', $patient);

        return response($exporter->portalSummary($patient), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="my-health-summary.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
