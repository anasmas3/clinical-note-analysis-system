<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Free slots, booking and cancelling (FR-48 to FR-53), following the prototype's
 * AppointmentService in services.js.
 *
 * Slots come from the doctor's weekly hours (doctor_schedules). The database's unique
 * key on doctor, date, start time and slot_lock is what stops double booking (FR-53):
 * if two people take the same slot at once, the second insert fails and they are told
 * the slot was just taken.
 */
class AppointmentService
{
    public const MAX_UPCOMING = 3;          // FR-49

    public const CANCEL_LIMIT_HOURS = 24;   // FR-51

    public const BOOK_AHEAD_DAYS = 60;

    public const SLOT_LENGTHS = [10, 15, 20, 30, 45, 60];

    public function __construct(private AuditLogger $audit) {}

    /** A date from a booking form: today up to 60 days ahead, else null. */
    public static function bookableDate(?string $value): ?Carbon
    {
        if (! $value || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) || ! strtotime($value)) {
            return null;
        }
        $date = Carbon::parse($value)->startOfDay();

        return $date->betweenIncluded(today(), today()->addDays(self::BOOK_AHEAD_DAYS)) ? $date : null;
    }

    /** Active doctors who have working hours, for the booking forms. */
    public function doctors(): Collection
    {
        return User::where('role_id', Role::idFor(Role::DOCTOR))
            ->where('status', User::STATUS_ACTIVE)
            ->whereHas('schedules')
            ->orderBy('full_name')
            ->get();
    }

    /**
     * Free start times ("10:20") for one doctor on one day: the doctor's hours for that
     * weekday in steps of the slot length, without live bookings and times already past.
     *
     * @return list<string>
     */
    public function freeSlots(User $doctor, Carbon $date): array
    {
        if ($date->isBefore(today()) || $date->isAfter(today()->addDays(self::BOOK_AHEAD_DAYS))) {
            return [];
        }

        $taken = Appointment::where('doctor_id', $doctor->id)
            ->whereDate('appt_date', $date)
            ->where('slot_lock', 1)
            ->pluck('start_time')
            ->map(fn ($t) => substr($t, 0, 5))
            ->all();

        $slots = [];
        foreach ($doctor->schedules()->where('day_of_week', $date->dayOfWeek)->orderBy('start_time')->get() as $hours) {
            $start = $date->copy()->setTimeFromTimeString($hours->start_time);
            $end = $date->copy()->setTimeFromTimeString($hours->end_time);
            for ($slot = $start; $slot->copy()->addMinutes($hours->slot_minutes) <= $end; $slot = $slot->copy()->addMinutes($hours->slot_minutes)) {
                $time = $slot->format('H:i');
                if (! in_array($time, $taken, true) && $slot->isFuture()) {
                    $slots[] = $time;
                }
            }
        }

        return array_values(array_unique($slots));
    }

    /** Confirmed appointments still to come for a patient account (FR-49). */
    public function upcomingCount(User $patientUser): int
    {
        return Appointment::where('patient_user_id', $patientUser->id)->upcoming()->count();
    }

    /**
     * Book a slot. Confirmed straight away (FR-49). A patient booking online gives
     * $patientUser; staff booking a call or walk-in give the account, the record, or both.
     *
     * @throws ValidationException with a message on the field that caused it
     */
    public function book(User $doctor, Carbon $date, string $time, string $reason, User $bookedBy, ?User $patientUser = null, ?Patient $patient = null): Appointment
    {
        $patient ??= $patientUser?->patientRecord;

        if ($bookedBy->isPatient() && $this->upcomingCount($bookedBy) >= self::MAX_UPCOMING) {
            throw ValidationException::withMessages(['time' => 'You already have '.self::MAX_UPCOMING.' upcoming appointments. Cancel one before booking another.']);
        }
        if (! in_array($time, $this->freeSlots($doctor, $date), true)) {
            throw ValidationException::withMessages(['time' => 'This time was just taken or is not available. Choose another time.']);
        }

        try {
            $appointment = DB::transaction(fn () => Appointment::create([
                'doctor_id' => $doctor->id,
                'patient_user_id' => $patientUser?->id,
                'patient_id' => $patient?->id,
                'appt_date' => $date->toDateString(),
                'start_time' => $time.':00',
                'reason' => trim($reason),
                'status' => 'confirmed',
                'slot_lock' => 1,
                'booked_by' => $bookedBy->id,
            ]));
        } catch (UniqueConstraintViolationException) {
            // Someone else took the slot between the check and the insert (FR-53)
            throw ValidationException::withMessages(['time' => 'This time was just taken. Choose another time.']);
        }

        $this->audit->log('book', $appointment);

        return $appointment;
    }

    /** A patient may cancel up to 24 hours before (FR-51). */
    public function patientCanCancel(Appointment $appointment): bool
    {
        return $appointment->status === 'confirmed'
            && now()->diffInMinutes($appointment->startsAt(), false) >= self::CANCEL_LIMIT_HOURS * 60;
    }

    /** Cancel, which frees the slot (FR-51, FR-53). Staff may cancel at any time. */
    public function cancel(Appointment $appointment, User $actor): void
    {
        if ($appointment->status !== 'confirmed') {
            throw ValidationException::withMessages(['appointment' => 'Only a confirmed appointment can be cancelled.']);
        }
        if ($actor->isPatient() && ! $this->patientCanCancel($appointment)) {
            throw ValidationException::withMessages(['appointment' => 'Appointments can only be cancelled up to 24 hours before. Call the clinic instead.']);
        }

        $appointment->update(['status' => 'cancelled', 'slot_lock' => null, 'cancelled_at' => now()]);
        $this->audit->log('cancel', $appointment);
    }

    /** Completed or no-show, once the appointment time has come (FR-52). */
    public function setStatus(Appointment $appointment, string $status): void
    {
        if ($appointment->status !== 'confirmed') {
            throw ValidationException::withMessages(['appointment' => 'Only a confirmed appointment can be updated.']);
        }
        if ($appointment->startsAt()->isFuture()) {
            throw ValidationException::withMessages(['appointment' => 'This appointment has not started yet.']);
        }

        $appointment->update(['status' => $status]);
        $this->audit->log($status === 'completed' ? 'complete' : 'no_show', $appointment);
    }

    /**
     * Replace a doctor's weekly hours (FR-48). $days maps a weekday (0 = Sunday) to
     * [start, end]; days left out are days off. Bookings already made are kept.
     *
     * @param  array<int, array{0: string, 1: string}>  $days
     */
    public function saveSchedule(User $doctor, array $days, int $slotMinutes): void
    {
        DB::transaction(function () use ($doctor, $days, $slotMinutes) {
            $doctor->schedules()->delete();
            foreach ($days as $day => [$start, $end]) {
                DoctorSchedule::create([
                    'doctor_id' => $doctor->id,
                    'day_of_week' => $day,
                    'start_time' => $start.':00',
                    'end_time' => $end.':00',
                    'slot_minutes' => $slotMinutes,
                ]);
            }
        });

        $this->audit->log('schedule', $doctor);
    }
}
