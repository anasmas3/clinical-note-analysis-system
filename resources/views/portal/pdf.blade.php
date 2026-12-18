{{-- The patient's own summary from the portal (FR-54): reviewed notes only, in plain words. --}}
@php
    $vitalNames = \App\Services\PatientRecordService::VITAL_NAMES;
    $noteTypes = \App\Services\PatientRecordService::NOTE_TYPES;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>My health summary</title>
    @include('reports.pdf-style')
</head>
<body>
    <div class="footer">Made on {{ now()->format('j M Y, H:i') }} from the CNAS patient portal. It shows only notes your doctor has reviewed. Ask your doctor if anything is unclear.</div>

    <h1>{{ $patient->fullName() }}</h1>
    <p class="muted">Record number (MRN) {{ $patient->mrn }}. Born {{ $patient->date_of_birth->format('j F Y') }}. Blood type {{ $patient->blood_type ?? 'not known' }}.</p>

    <h2>Allergies</h2>
    <p>{{ $allergies->isEmpty() ? 'No allergies recorded.' : $allergies->map(fn ($a) => ucfirst($a->substance).' ('.$a->severity.')')->implode(', ').'.' }}</p>

    <h2>Medicines</h2>
    <p>{{ $medications->isEmpty() ? 'No medicines in your reviewed notes.' : $medications->map(fn ($m) => $m['name'].($m['dose'] ? ' '.$m['dose'] : ''))->implode(', ').'.' }}</p>

    <h2>Health conditions</h2>
    <p>{{ $diagnoses->isEmpty() ? 'No conditions in your reviewed notes.' : $diagnoses->map(fn ($d) => ucfirst($d))->implode(', ').'.' }}</p>

    <h2>Latest measurements</h2>
    @if ($vitals->isEmpty())
        <p>No measurements in your reviewed notes.</p>
    @else
        <table>
            <thead><tr><th>Measurement</th><th>Value</th><th>Date</th><th></th></tr></thead>
            <tbody>
                @foreach ($vitals as $vital)
                    <tr>
                        <td>{{ $vitalNames[$vital->type] }}</td>
                        <td>{{ $vital->value }} {{ $vital->unit }}</td>
                        <td>{{ $vital->recorded_at->format('j M Y') }}</td>
                        <td>{{ $vital->is_abnormal ? 'Outside the normal range' : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Visit summaries</h2>
    @forelse ($notes as $note)
        <div class="box">
            <p><strong>{{ $noteTypes[$note->note_type] }}, {{ $note->created_at->format('j F Y') }}, by {{ $note->author->full_name }}</strong></p>
            @foreach (explode("\n", (string) $note->summary) as $line)
                @if (trim($line) !== '')<p>{{ $line }}</p>@endif
            @endforeach
        </div>
    @empty
        <p>No visit summaries yet.</p>
    @endforelse
</body>
</html>
