{{-- This week, Sunday to Saturday (the clinic's week), with today marked. $busyDays (date => count) adds a dot on days with appointments. --}}
@php
    $busyDays ??= [];
    $start = now()->startOfWeek(\Carbon\CarbonInterface::SUNDAY);
@endphp
<div class="week-strip" aria-label="This week">
    @for ($i = 0; $i < 7; $i++)
        @php $day = $start->copy()->addDays($i); @endphp
        <div>
            <span>{{ $day->format('D') }}</span>
            @php $count = $busyDays[$day->toDateString()] ?? 0; @endphp
            <b @class(['is-today' => $day->isToday(), 'is-busy' => $count > 0]) @if ($day->isToday()) aria-current="date" @endif
               @if ($count > 0) title="{{ $count }} {{ Str::plural('appointment', $count) }}" @endif>{{ $day->format('j') }}@if ($count > 0)<span class="sr-only">, {{ $count }} {{ Str::plural('appointment', $count) }}</span>@endif</b>
        </div>
    @endfor
</div>
