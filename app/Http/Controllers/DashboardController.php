<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\ClinicalNote;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard (SDD screen 3): one page per role.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return view('dashboards.admin', [
                'pendingApprovals' => User::where('status', User::STATUS_PENDING_APPROVAL)->count(),
                'activeByRole' => Role::withCount(['users' => fn ($q) => $q->where('status', User::STATUS_ACTIVE)])->get(),
                'suspended' => User::where('status', User::STATUS_SUSPENDED)->count(),
                'recentEvents' => AuditLog::with('user')->latest('id')->limit(8)->get(),
            ]);
        }

        if ($user->isPatient()) {
            $upcoming = $user->bookedAppointments()->upcoming()->with('doctor')->orderBy('appt_date')->orderBy('start_time')->get();

            return view('dashboards.patient', [
                'record' => $user->patientRecord,
                'upcoming' => $upcoming,
                'busyDays' => $this->busyDays($upcoming),
                'reviewedNotes' => $user->patientRecord?->notes()->where('status', ClinicalNote::STATUS_REVIEWED)->count() ?? 0,
            ]);
        }

        // A doctor's own appointments today and this week (FR-52)
        $week = $user->hasRole('doctor')
            ? $user->doctorAppointments()->where('status', '!=', 'cancelled')
                ->whereDate('appt_date', '>=', now()->startOfWeek(\Carbon\CarbonInterface::SUNDAY))
                ->whereDate('appt_date', '<=', now()->endOfWeek(\Carbon\CarbonInterface::SATURDAY))
                ->with(['patient', 'patientUser'])->orderBy('appt_date')->orderBy('start_time')->get()
            : collect();

        return view('dashboards.clinical', [
            'myAnalysed' => ClinicalNote::where('author_id', $user->id)->whereIn('status', [ClinicalNote::STATUS_ANALYZED, ClinicalNote::STATUS_REVIEWED])->count(),
            'openAlerts' => Alert::open()->count(),
            'highAlerts' => Alert::open()->where('severity', 'high')->count(),
            'toReview' => ClinicalNote::where('status', ClinicalNote::STATUS_ANALYZED)->count(),
            'recentNotes' => ClinicalNote::with(['patient', 'author'])->latest('updated_at')->limit(6)->get(),
            'today' => $week->filter(fn (Appointment $a) => $a->appt_date->isToday())->values(),
            'busyDays' => $this->busyDays($week),
        ]);
    }

    /** How many appointments fall on each day, for the week strip. */
    private function busyDays($appointments): array
    {
        return $appointments->countBy(fn (Appointment $a) => $a->appt_date->toDateString())->all();
    }
}
