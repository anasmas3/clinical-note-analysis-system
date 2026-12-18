{{-- This week, Sunday to Saturday (the clinic's week), with today marked. --}}
@php
    $start = now()->startOfWeek(\Carbon\CarbonInterface::SUNDAY);
@endphp
<div class="week-strip" aria-label="This week">
    @for ($i = 0; $i < 7; $i++)
        @php $day = $start->copy()->addDays($i); @endphp
        <div>
            <span>{{ $day->format('D') }}</span>
            <b @class(['is-today' => $day->isToday()]) @if ($day->isToday()) aria-current="date" @endif>{{ $day->format('j') }}</b>
        </div>
    @endfor
</div>
