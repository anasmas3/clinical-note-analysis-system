<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\ClinicalNote;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\User;
use App\Services\AppointmentService;
use Database\Seeders\SettingsSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * FR-48 to FR-53: working hours, free slots, booking, cancelling and marking visits.
 * The prototype's booking checks: at most 3 upcoming, cancel up to 24 hours before,
 * staff cancel any time, no double booking, a cancelled slot is free again.
 */
class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private User $patientUser;

    /** Friday 18 December 2026, 09:00. The next Sunday is the 20th. */
    private const NOW = '2026-12-18 09:00';

    private const SUNDAY = '2026-12-20';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->travelTo(self::NOW);
        $this->doctor = User::factory()->create(['full_name' => 'Dr. Sarah Mitchell']);
        $this->hours($this->doctor);
        $this->patientUser = User::factory()->patient()->create();
    }

    /** Sunday to Thursday, 10:00 to 11:00, in 20-minute slots: 10:00, 10:20, 10:40. */
    private function hours(User $doctor): void
    {
        foreach (range(0, 4) as $day) {
            DoctorSchedule::create(['doctor_id' => $doctor->id, 'day_of_week' => $day, 'start_time' => '10:00:00', 'end_time' => '11:00:00', 'slot_minutes' => 20]);
        }
    }

    private function book(User $as, string $date = self::SUNDAY, string $time = '10:00', ?User $doctor = null)
    {
        return $this->actingAs($as)->post(route('portal.book.store'), [
            'doctor' => ($doctor ?? $this->doctor)->id, 'date' => $date, 'time' => $time, 'reason' => 'Blood pressure check',
        ]);
    }

    public function test_free_slots_come_from_the_working_hours(): void
    {
        $slots = app(AppointmentService::class);
        $this->assertSame(['10:00', '10:20', '10:40'], $slots->freeSlots($this->doctor, Carbon::parse(self::SUNDAY)));
        $this->assertSame([], $slots->freeSlots($this->doctor, Carbon::parse('2026-12-18')), 'Friday is a day off');
        $this->assertSame([], $slots->freeSlots($this->doctor, Carbon::parse('2026-12-17')), 'the past');
        $this->assertSame([], $slots->freeSlots($this->doctor, today()->addDays(61)), 'too far ahead');

        $this->book($this->patientUser, time: '10:20')->assertSessionHasNoErrors();
        $this->assertSame(['10:00', '10:40'], $slots->freeSlots($this->doctor, Carbon::parse(self::SUNDAY)));

        // Today: only the times still to come
        $this->travelTo('2026-12-20 10:10');
        $this->assertSame(['10:40'], $slots->freeSlots($this->doctor, today()));

        // The booking page lists them for the chosen doctor and day
        $this->travelTo(self::NOW);
        $this->actingAs($this->patientUser)->get(route('portal.book', ['doctor' => $this->doctor->id, 'date' => self::SUNDAY]))
            ->assertOk()->assertSee('value="10:00"', false)->assertDontSee('value="10:20"', false);
        $this->actingAs($this->patientUser)->get(route('portal.book', ['doctor' => $this->doctor->id, 'date' => '2026-12-18']))
            ->assertOk()->assertSee('does not work on Fridays');
    }

    public function test_a_patient_books_and_the_booking_is_confirmed(): void
    {
        $this->book($this->patientUser)->assertRedirect(route('portal.appointments'))
            ->assertSessionHas('status', 'Confirmed: Sun 20 Dec 2026, 10:00 with Dr. Sarah Mitchell.');

        $appointment = Appointment::sole();
        $this->assertSame('confirmed', $appointment->status);
        $this->assertSame($this->patientUser->id, $appointment->patient_user_id);
        $this->assertSame($this->patientUser->id, $appointment->booked_by);
        $this->assertNull($appointment->patient_id, 'not linked yet');
        $this->assertSame(1, AuditLog::where('action', 'book')->count());

        $this->actingAs($this->patientUser)->get(route('portal.appointments'))->assertOk()
            ->assertSee('Sun 20 Dec 2026, 10:00 with Dr. Sarah Mitchell')->assertSee('Cancel');
        $this->actingAs($this->doctor)->get(route('appointments.index'))->assertOk()
            ->assertSee($this->patientUser->full_name)->assertSee('Not linked yet. Link record');
    }

    public function test_a_patient_has_at_most_three_upcoming_appointments(): void
    {
        $this->book($this->patientUser, time: '10:00');
        $this->book($this->patientUser, time: '10:20');
        $this->book($this->patientUser, '2026-12-21', '10:00');
        $this->book($this->patientUser, '2026-12-21', '10:20')
            ->assertSessionHasErrors(['time' => 'You already have 3 upcoming appointments. Cancel one before booking another.']);
        $this->assertSame(3, Appointment::count());
        $this->actingAs($this->patientUser)->get(route('portal.book'))->assertSee('You already have 3 upcoming appointments');

        // Cancelling one makes room again
        $this->actingAs($this->patientUser)->post(route('portal.appointments.cancel', Appointment::first()->id));
        $this->book($this->patientUser, '2026-12-21', '10:20')->assertSessionHasNoErrors();
    }

    public function test_a_time_slot_is_never_given_to_two_patients(): void
    {
        $other = User::factory()->patient()->create();
        $this->book($this->patientUser)->assertSessionHasNoErrors();
        $this->book($other)->assertSessionHasErrors(['time' => 'This time was just taken or is not available. Choose another time.']);
        $this->assertSame(1, Appointment::count());

        // Two requests at the same moment both pass the check; the database refuses the second (FR-53)
        $row = Appointment::first()->only(['doctor_id', 'appt_date', 'start_time', 'reason', 'booked_by']);
        try {
            Appointment::create($row + ['patient_user_id' => $other->id, 'status' => 'confirmed', 'slot_lock' => 1]);
            $this->fail('The unique key allowed a double booking.');
        } catch (UniqueConstraintViolationException) {
            $this->assertSame(1, Appointment::count());
        }

        // A cancelled booking stays in history and frees the slot
        $this->actingAs($this->patientUser)->post(route('portal.appointments.cancel', Appointment::first()->id))->assertSessionHasNoErrors();
        $this->assertNull(Appointment::first()->slot_lock);
        $this->book($other)->assertSessionHasNoErrors();
        $this->assertSame(['cancelled', 'confirmed'], Appointment::orderBy('id')->pluck('status')->all());
    }

    public function test_patients_cancel_up_to_24_hours_before_and_staff_at_any_time(): void
    {
        $this->book($this->patientUser, time: '10:00');
        $appointment = Appointment::sole();

        // Saturday 10:30: less than 24 hours to go
        $this->travelTo('2026-12-19 10:30');
        $this->flushSession();   // a day later the idle timeout (FR-06) would log out
        $this->actingAs($this->patientUser)->get(route('portal.appointments'))->assertSee('Less than 24 hours to go');
        $this->actingAs($this->patientUser)->post(route('portal.appointments.cancel', $appointment->id))
            ->assertSessionHasErrors(['appointment' => 'Appointments can only be cancelled up to 24 hours before. Call the clinic instead.']);
        $this->assertSame('confirmed', $appointment->fresh()->status);

        // Someone else's booking is not found at all
        $this->actingAs(User::factory()->patient()->create())->post(route('portal.appointments.cancel', $appointment->id))->assertNotFound();

        // Another doctor cannot touch it; the doctor and the admin can
        $this->actingAs(User::factory()->create())->post(route('appointments.cancel', $appointment))->assertForbidden();
        $this->actingAs($this->doctor)->post(route('appointments.cancel', $appointment))->assertSessionHasNoErrors();
        $appointment->refresh();
        $this->assertSame('cancelled', $appointment->status);
        $this->assertNotNull($appointment->cancelled_at);
        $this->assertSame(1, AuditLog::where('action', 'cancel')->count());
        $this->actingAs($this->doctor)->post(route('appointments.cancel', $appointment))
            ->assertSessionHasErrors(['appointment' => 'Only a confirmed appointment can be cancelled.']);
    }

    public function test_staff_book_for_a_caller_or_a_walk_in(): void
    {
        $walkIn = Patient::factory()->create(['first_name' => 'Omar', 'last_name' => 'Farouk']);
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create(['full_name' => 'Dr. Emily Chen']);
        $this->hours($other);

        // A doctor books into their own diary
        $this->actingAs($this->doctor)->get(route('appointments.create', ['date' => self::SUNDAY, 'who' => 'patient:'.$walkIn->id]))
            ->assertOk()->assertSee('<option value="patient:'.$walkIn->id.'" selected>Farouk, Omar, MRN '.$walkIn->mrn.'</option>', false)->assertSee('value="10:00"', false);
        $this->actingAs($this->doctor)->post(route('appointments.store'), ['who' => 'patient:'.$walkIn->id, 'date' => self::SUNDAY, 'time' => '10:00', 'reason' => 'Walk-in, cough'])
            ->assertRedirect(route('appointments.index'));
        $this->assertSame($walkIn->id, Appointment::sole()->patient_id);
        $this->assertSame($this->doctor->id, Appointment::sole()->doctor_id);

        // The admin chooses the doctor; the 3-appointment limit is for online booking only
        foreach (['10:00', '10:20', '10:40', '10:00'] as $i => $time) {
            $this->actingAs($admin)->post(route('appointments.store'), ['who' => 'user:'.$this->patientUser->id, 'doctor' => $other->id,
                'date' => $i < 3 ? self::SUNDAY : '2026-12-21', 'time' => $time, 'reason' => 'Phoned in'])->assertSessionHasNoErrors();
        }
        $this->assertSame(4, Appointment::where('patient_user_id', $this->patientUser->id)->count());

        // Each doctor sees their own; the admin sees all; nurses and patients cannot open the page
        $this->flushSession();   // the admin's "Booked ..." message would show on the next page
        $this->actingAs($this->doctor)->get(route('appointments.index'))->assertSee('Omar Farouk')->assertDontSee($this->patientUser->full_name);
        $this->actingAs($admin)->get(route('appointments.index'))->assertSee('Omar Farouk')->assertSee($this->patientUser->full_name)->assertSee('Dr. Emily Chen');
        $this->actingAs(User::factory()->nurse()->create())->get(route('appointments.index'))->assertForbidden();
        $this->actingAs($this->patientUser)->get(route('appointments.index'))->assertForbidden();
        $this->actingAs($this->doctor)->get(route('portal.book'))->assertForbidden();
    }

    public function test_a_visit_is_marked_and_a_note_starts_from_it(): void
    {
        $patient = Patient::factory()->create(['user_id' => $this->patientUser->id]);
        $this->book($this->patientUser)->assertSessionHasNoErrors();
        $appointment = Appointment::sole();
        $this->assertSame($patient->id, $appointment->patient_id, 'a linked patient\'s booking carries the record');

        $this->actingAs($this->doctor)->post(route('appointments.status', $appointment), ['status' => 'completed'])
            ->assertSessionHasErrors(['appointment' => 'This appointment has not started yet.']);

        $this->travelTo('2026-12-20 10:05');
        $this->flushSession();
        $this->actingAs($this->doctor)->get(route('appointments.index', ['when' => 'past']))->assertOk()
            ->assertSee('No-show')->assertSee(route('notes.create', ['appointment' => $appointment->id]));
        $this->actingAs($this->doctor)->get(route('dashboard'))->assertSee('10:00, '.$patient->fullName());

        $this->actingAs($this->doctor)->post(route('appointments.status', $appointment), ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $appointment->fresh()->status);

        $this->actingAs($this->doctor)->get(route('notes.create', ['appointment' => $appointment->id]))->assertOk()
            ->assertSee('For the appointment of '.$patient->fullName())->assertSee('name="appointment_id" value="'.$appointment->id.'"', false);
        $this->actingAs($this->doctor)->post(route('notes.store'), ['patient_id' => $patient->id, 'appointment_id' => $appointment->id,
            'note_type' => 'progress', 'input' => 'typed', 'raw_text' => 'BP 130/85. Feels well.'])->assertSessionHasNoErrors();
        $this->assertSame($appointment->id, ClinicalNote::sole()->appointment_id);

        // Only the doctor's own appointment, and only for its patient
        $this->actingAs(User::factory()->create())->get(route('notes.create', ['appointment' => $appointment->id]))->assertNotFound();
        $this->actingAs($this->doctor)->post(route('notes.store'), ['patient_id' => Patient::factory()->create()->id, 'appointment_id' => $appointment->id,
            'note_type' => 'progress', 'input' => 'typed', 'raw_text' => 'x'])->assertSessionHasErrors('patient_id');
    }

    public function test_a_doctor_sets_weekly_hours_and_appointment_length(): void
    {
        $this->actingAs($this->doctor)->get(route('schedule'))->assertOk()->assertSee('20 minutes');

        $this->actingAs($this->doctor)->put(route('schedule.update'), [
            'slot_minutes' => 30,
            'days' => [1 => ['on' => '1', 'start' => '09:00', 'end' => '10:30'], 3 => ['on' => '1', 'start' => '13:00', 'end' => '14:00']],
        ])->assertRedirect(route('schedule'));

        $this->assertSame([1, 3], $this->doctor->schedules()->orderBy('day_of_week')->pluck('day_of_week')->all());
        $slots = app(AppointmentService::class);
        $this->assertSame(['09:00', '09:30', '10:00'], $slots->freeSlots($this->doctor, Carbon::parse('2026-12-21')));
        $this->assertSame([], $slots->freeSlots($this->doctor, Carbon::parse(self::SUNDAY)));
        $this->assertSame(1, AuditLog::where('action', 'schedule')->count());

        $this->actingAs($this->doctor)->put(route('schedule.update'), ['slot_minutes' => 30, 'days' => [2 => ['on' => '1', 'start' => '12:00', 'end' => '12:10']]])
            ->assertSessionHasErrors(['days.2.end' => 'On Tuesday, the end time must be at least one appointment length after the start time.']);
        $this->actingAs($this->doctor)->put(route('schedule.update'), ['slot_minutes' => 25, 'days' => []])->assertSessionHasErrors('slot_minutes');

        // A doctor without hours is not offered to patients
        $this->actingAs($this->doctor)->put(route('schedule.update'), ['slot_minutes' => 20, 'days' => []])->assertSessionHasNoErrors();
        $this->actingAs($this->patientUser)->get(route('portal.book'))->assertSee('No doctor has opened their diary yet');
        $this->actingAs(User::factory()->admin()->create())->get(route('schedule'))->assertForbidden();
    }
}
