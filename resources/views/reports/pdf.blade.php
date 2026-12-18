{{-- A report as PDF (FR-39). --}}
@php $max = $report['chart'] ? max(max($report['chart']), 1) : 1; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    @include('reports.pdf-style')
</head>
<body>
    <div class="footer">CNAS report made on {{ now()->format('j M Y, H:i') }} from fictional demo data. CNAS supports, and does not replace, clinical judgement.</div>

    <h1>{{ $report['title'] }}</h1>
    <p class="muted">{{ $report['filters'] }}</p>
    @if ($report['note'])<p>{{ $report['note'] }}</p>@endif

    @if ($report['chart'])
        <h2>{{ $report['chartLabel'] }}</h2>
        <table>
            @foreach ($report['chart'] as $label => $value)
                <tr>
                    <td style="width: 22%;">{{ $label }}</td>
                    <td><div class="bar" style="width: {{ round($value / $max * 100) }}%;"></div></td>
                    <td style="width: 12%; text-align: right;">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($report['rows'])
        <h2>Table</h2>
        <table>
            <thead><tr>@foreach ($report['columns'] as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($report['rows'] as $row)
                    <tr @class(['total' => $loop->last && $report['type'] === 'demographics'])>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>No data matches these filters.</p>
    @endif
</body>
</html>
