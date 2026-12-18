{{--
    Free times as a row of choices (FR-49, FR-50). Needs $doctor, $date and $slots.
    The radio buttons belong to the booking form around this partial.
--}}
<fieldset class="form-group">
    <legend class="form-label">Free times on {{ $date->format('l j F') }} <span class="required">*</span></legend>
    @if ($slots === [])
        <p class="text-secondary">
            @if ($doctor->schedules->where('day_of_week', $date->dayOfWeek)->isEmpty())
                {{ $doctor->full_name }} does not work on {{ $date->format('l') }}s. They work on {{ $doctor->schedules->sortBy('day_of_week')->map->dayName()->unique()->join(', ', ' and ') }}.
            @else
                No free times left on this day. Try another date.
            @endif
        </p>
    @else
        <div class="slot-grid">
            @foreach ($slots as $time)
                <label class="slot-chip">
                    <input type="radio" name="time" value="{{ $time }}" @checked(old('time') === $time) required>
                    <span>{{ $time }}</span>
                </label>
            @endforeach
        </div>
        <p class="form-hint">Each appointment is {{ $doctor->schedules->first()->slot_minutes }} minutes.</p>
    @endif
    <x-input-error :messages="$errors->get('time')" />
</fieldset>
