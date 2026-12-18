{{-- A doctor's weekly working hours and appointment length (SDD screen 22, FR-48). Free times come from these. --}}
<x-app-layout title="My Schedule">
    <div class="page-header">
        <div class="page-header-left">
            <h1>My schedule</h1>
            <p>Set the days and hours you see patients. CNAS splits them into appointments of the length you choose, and patients book the free ones.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="card" style="max-width: 760px;">
        <div class="card-body">
            <form method="POST" action="{{ route('schedule.update') }}">
                @csrf
                @method('PUT')

                <div class="form-group" style="max-width: 280px;">
                    <label for="slot_minutes" class="form-label">Appointment length</label>
                    <select id="slot_minutes" name="slot_minutes" class="form-select">
                        @foreach (\App\Services\AppointmentService::SLOT_LENGTHS as $minutes)
                            <option value="{{ $minutes }}" @selected((int) old('slot_minutes', $slotMinutes) === $minutes)>{{ $minutes }} minutes</option>
                        @endforeach
                    </select>
                </div>

                <fieldset class="plain-fieldset">
                    <legend class="form-label">Working hours</legend>
                    <div class="schedule-rows">
                        @foreach (\App\Models\DoctorSchedule::DAYS as $day => $name)
                            @php
                                $row = $hours->get($day);
                                $on = (bool) old("days.$day.on", $row !== null);
                            @endphp
                            <div class="schedule-row" data-schedule-row>
                                <label class="form-check schedule-day">
                                    <input type="checkbox" name="days[{{ $day }}][on]" value="1" @checked($on)>
                                    <span>{{ $name }}</span>
                                </label>
                                <div class="schedule-times">
                                    <label class="sr-only" for="start-{{ $day }}">{{ $name }} start</label>
                                    <input id="start-{{ $day }}" type="time" name="days[{{ $day }}][start]" class="form-input" step="300"
                                           value="{{ old("days.$day.start", $row ? substr($row->start_time, 0, 5) : '10:00') }}" @disabled(! $on)>
                                    <span class="text-secondary">to</span>
                                    <label class="sr-only" for="end-{{ $day }}">{{ $name }} end</label>
                                    <input id="end-{{ $day }}" type="time" name="days[{{ $day }}][end]" class="form-input" step="300"
                                           value="{{ old("days.$day.end", $row ? substr($row->end_time, 0, 5) : '14:00') }}" @disabled(! $on)>
                                </div>
                                <span class="schedule-off text-secondary text-small" @if ($on) hidden @endif>Day off</span>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                <p class="form-hint">
                    Bookings already made stay as they are, even outside new hours.
                    @if ($upcoming > 0) You have {{ $upcoming }} upcoming {{ Str::plural('appointment', $upcoming) }}; <a href="{{ route('appointments.index') }}">see them</a>. @endif
                </p>
                <button type="submit" class="btn btn-primary mt-sm">Save my hours</button>
            </form>
        </div>
    </div>

    <script>
        // Times are only editable on working days
        document.querySelectorAll('[data-schedule-row]').forEach(row => {
            const box = row.querySelector('input[type=checkbox]');
            const sync = () => {
                row.querySelectorAll('input[type=time]').forEach(t => t.disabled = !box.checked);
                row.querySelector('.schedule-off').hidden = box.checked;
            };
            box.addEventListener('change', sync);
        });
    </script>
</x-app-layout>
