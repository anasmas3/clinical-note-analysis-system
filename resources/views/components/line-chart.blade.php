{{--
    A line chart drawn as SVG on the server: the patient's vital signs (FR-37).
    Usage: <x-line-chart :labels="['12 Jan', '20 Jan']" :series="['Heart rate' => [76, 82]]" label="Vital signs" />
    Each series has one value (or null) per label. The numbers are also in a hidden table.
--}}
@props(['labels' => [], 'series' => [], 'label' => 'Chart', 'height' => 220])
@php
    $count = count($labels);
    $all = collect($series)->flatten()->filter(fn ($v) => $v !== null);
    $min = $all->isEmpty() ? 0 : floor($all->min() / 10) * 10;
    $max = $all->isEmpty() ? 1 : ceil($all->max() / 10) * 10;
    if ($max <= $min) { $max = $min + 10; }
    $left = 40; $right = 16; $bottom = 30; $top = 14;
    $width = max(360, $count * 70 + $left + $right);
    $plot = $height - $top - $bottom;
    $x = fn ($i) => $count > 1 ? $left + ($width - $left - $right) * $i / ($count - 1) : $left + ($width - $left - $right) / 2;
    $y = fn ($v) => $top + $plot - $plot * ($v - $min) / ($max - $min);
    $colours = ['chart-line-1', 'chart-line-2', 'chart-line-3', 'chart-line-4', 'chart-line-5', 'chart-line-6'];
@endphp
<figure {{ $attributes->merge(['class' => 'chart']) }}>
    @if ($all->isEmpty())
        <div class="chart-empty">No vital signs recorded yet.</div>
    @else
        <svg viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $label }}" preserveAspectRatio="xMidYMid meet">
            @foreach ([0, 0.5, 1] as $tick)
                @php $value = $min + ($max - $min) * $tick; @endphp
                <line x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ $y($value) }}" y2="{{ $y($value) }}" class="chart-grid" />
                <text x="{{ $left - 6 }}" y="{{ $y($value) + 4 }}" class="chart-axis" text-anchor="end">{{ round($value) }}</text>
            @endforeach
            @foreach ($labels as $i => $text)
                <text x="{{ $x($i) }}" y="{{ $height - 10 }}" class="chart-axis" text-anchor="middle">{{ $text }}</text>
            @endforeach
            @foreach (array_values($series) as $s => $values)
                @php
                    $points = collect($values)->map(fn ($v, $i) => $v === null ? null : round($x($i), 1).','.round($y($v), 1))->filter();
                    $name = array_keys($series)[$s];
                @endphp
                <polyline points="{{ $points->implode(' ') }}" class="chart-line {{ $colours[$s % 6] }}" />
                @foreach ($values as $i => $v)
                    @if ($v !== null)
                        <circle cx="{{ $x($i) }}" cy="{{ $y($v) }}" r="4" class="chart-dot {{ $colours[$s % 6] }}"><title>{{ $name }}, {{ $labels[$i] }}: {{ $v }}</title></circle>
                    @endif
                @endforeach
            @endforeach
        </svg>
        <figcaption class="chart-legend">
            @foreach (array_keys($series) as $s => $name)
                <span><i class="{{ $colours[$s % 6] }}"></i>{{ $name }}</span>
            @endforeach
        </figcaption>
    @endif
    <table class="sr-only">
        <caption>{{ $label }}</caption>
        <tr><th scope="col">Date</th>@foreach (array_keys($series) as $name)<th scope="col">{{ $name }}</th>@endforeach</tr>
        @foreach ($labels as $i => $text)
            <tr><th scope="row">{{ $text }}</th>@foreach ($series as $values)<td>{{ $values[$i] ?? '' }}</td>@endforeach</tr>
        @endforeach
    </table>
</figure>
