{{--
    A bar chart drawn as SVG on the server (analytics and reports, FR-11, FR-38).
    Usage: <x-bar-chart :data="['Jan 2025' => 3, 'Feb 2025' => 5]" label="Notes per month" />
    The numbers are also in a visually hidden table for screen readers.
--}}
@props(['data' => [], 'label' => 'Chart', 'height' => 200, 'unit' => ''])
@php
    $values = array_values($data);
    $labels = array_keys($data);
    $count = count($values);
    $max = $count ? max(max($values), 1) : 1;
    $niceMax = $max <= 5 ? 5 : (int) (ceil($max / (10 ** floor(log10($max)) / 2)) * (10 ** floor(log10($max)) / 2));
    $left = 36; $bottom = 34; $top = 18;
    $width = max(320, $count * 44 + $left);
    $plot = $height - $bottom - $top;
    $slot = $count ? ($width - $left) / $count : 0;
    $barWidth = min(36, $slot * 0.62);
    $labelEvery = (int) max(1, ceil($count / 14));
    $fmt = fn ($v) => (fmod((float) $v, 1.0) === 0.0 ? number_format($v) : number_format($v, 1)).$unit;
@endphp
<figure {{ $attributes->merge(['class' => 'chart']) }}>
    @if ($count === 0 || array_sum($values) == 0)
        <div class="chart-empty">Nothing to show for these dates.</div>
    @else
        <svg viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $label }}" preserveAspectRatio="xMidYMid meet">
            @foreach ([0, 0.5, 1] as $tick)
                @php $y = $top + $plot - $plot * $tick; @endphp
                <line x1="{{ $left }}" x2="{{ $width }}" y1="{{ $y }}" y2="{{ $y }}" class="chart-grid" />
                <text x="{{ $left - 6 }}" y="{{ $y + 4 }}" class="chart-axis" text-anchor="end">{{ $fmt($niceMax * $tick) }}</text>
            @endforeach
            @foreach ($values as $i => $value)
                @php
                    $h = $plot * $value / $niceMax;
                    $x = $left + $slot * $i + ($slot - $barWidth) / 2;
                @endphp
                <rect x="{{ $x }}" y="{{ $top + $plot - $h }}" width="{{ $barWidth }}" height="{{ max($h, $value > 0 ? 2 : 0) }}" rx="5" class="chart-bar">
                    <title>{{ $labels[$i] }}: {{ $fmt($value) }}</title>
                </rect>
                @if ($count <= 16 && $value > 0)
                    <text x="{{ $x + $barWidth / 2 }}" y="{{ $top + $plot - $h - 5 }}" class="chart-value" text-anchor="middle">{{ $fmt($value) }}</text>
                @endif
                @if ($i % $labelEvery === 0)
                    <text x="{{ $x + $barWidth / 2 }}" y="{{ $height - 12 }}" class="chart-axis" text-anchor="middle">{{ $labels[$i] }}</text>
                @endif
            @endforeach
        </svg>
    @endif
    <table class="sr-only">
        <caption>{{ $label }}</caption>
        @foreach ($data as $name => $value)
            <tr><th scope="row">{{ $name }}</th><td>{{ $fmt($value) }}</td></tr>
        @endforeach
    </table>
</figure>
