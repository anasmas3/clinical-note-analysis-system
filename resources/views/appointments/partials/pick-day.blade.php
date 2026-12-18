{{--
    The first half of a booking form: choose the doctor and the date, and the page
    reloads with that day's free times. Needs $doctors, $doctor, $date and $action;
    $chooseDoctor (default true) is optional. With $accounts and $records it also asks
    who the booking is for (staff booking, FR-50).
--}}
@php $chooseDoctor ??= true; @endphp
<form method="GET" action="{{ $action }}" class="form-grid" data-pick-day>
    @isset($accounts)
        @include('appointments.partials.who')
    @endisset
    @if ($chooseDoctor)
        <div class="form-group">
            <label for="doctor" class="form-label">Doctor <span class="required">*</span></label>
            <select id="doctor" name="doctor" class="form-select" required>
                <option value="">Choose a doctor</option>
                @foreach ($doctors as $option)
                    <option value="{{ $option->id }}" @selected($doctor?->id === $option->id)>{{ $option->full_name }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <div class="form-group">
        <label for="date" class="form-label">Date <span class="required">*</span></label>
        <input id="date" name="date" type="date" class="form-input" required
               value="{{ $date?->toDateString() }}" min="{{ today()->toDateString() }}" max="{{ today()->addDays(\App\Services\AppointmentService::BOOK_AHEAD_DAYS)->toDateString() }}">
    </div>
    <div class="form-group pick-day-submit">
        <button type="submit" class="btn btn-secondary">Show free times</button>
    </div>
</form>
<script>
    // Show the free times as soon as both are chosen, without pressing the button
    document.querySelectorAll('[data-pick-day]').forEach(form => {
        form.addEventListener('change', () => {
            if ([...form.querySelectorAll('[required]')].every(f => f.value)) form.requestSubmit();
        });
    });
</script>
