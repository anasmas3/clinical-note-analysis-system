{{-- One patient's summary as PDF (FR-39): details, allergies, diagnoses, medications, vital signs, notes and observations. --}}
@php
    $vitalNames = ['bp' => 'Blood pressure', 'hr' => 'Heart rate', 'temp' => 'Temperature', 'spo2' => 'Oxygen saturation', 'rr' => 'Respiratory rate', 'glucose' => 'Blood glucose'];
    $entities = $patient->notes->flatMap->entities;
    $diagnoses = $entities->filter(fn ($e) => in_array($e->category, ['diagnosis', 'history'], true) && $e->term?->category === 'diagnosis')->unique('term_id');
    $medications = $entities->filter(fn ($e) => in_array($e->category, ['medication', 'treatment_plan'], true) && $e->term?->category === 'medication')->sortByDesc(fn ($e) => $e->value !== null)->unique('term_id')->sortBy('start_pos');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Patient summary, MRN {{ $patient->mrn }}</title>
    @include('reports.pdf-style')
</head>
<body>
    <div class="footer">CNAS patient summary made on {{ now()->format('j M Y, H:i') }} from fictional demo data. Confidential. CNAS supports, and does not replace, clinical judgement.</div>

    <h1>{{ $patient->fullName() }}</h1>
    <p class="muted">MRN {{ $patient->mrn }}. {{ ucfirst($patient->gender) }}, {{ $patient->age() }} years old, born {{ $patient->date_of_birth->format('j M Y') }}. Blood type {{ $patient->blood_type ?? 'not known' }}.</p>

    <h2>Allergies</h2>
    <p>{{ $patient->allergies->isEmpty() ? 'None recorded.' : $patient->allergies->map(fn ($a) => ucfirst($a->substance).' ('.$a->severity.')')->implode(', ').'.' }}</p>

    <h2>Diagnoses</h2>
    <p>{{ $diagnoses->isEmpty() ? 'None recognised in the notes.' : $diagnoses->map(fn ($e) => $e->term->term.($e->term->icd10_code ? ' ('.$e->term->icd10_code.')' : ''))->implode(', ').'.' }}</p>

    <h2>Medications</h2>
    <p>{{ $medications->isEmpty() ? 'None recognised in the notes.' : $medications->map(fn ($e) => trim($e->term->term.' '.$e->value.' '.$e->unit.' '.$e->frequency))->implode(', ').'.' }}</p>

    <h2>Vital signs</h2>
    @if ($patient->vitalSigns->isEmpty())
        <p>None recorded.</p>
    @else
        <table>
            <thead><tr><th>Date</th><th>Vital sign</th><th>Value</th><th></th></tr></thead>
            <tbody>
                @foreach ($patient->vitalSigns as $vital)
                    <tr>
                        <td>{{ $vital->recorded_at->format('j M Y, H:i') }}</td>
                        <td>{{ $vitalNames[$vital->type] }}</td>
                        <td>{{ $vital->value }} {{ $vital->unit }}</td>
                        <td>{{ $vital->is_abnormal ? 'Abnormal' : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Notes</h2>
    @forelse ($patient->notes as $note)
        <div class="box">
            <p><strong>{{ $note->created_at->format('j M Y') }}, {{ $note->note_type }} note by {{ $note->author->full_name }}</strong></p>
            @foreach (explode("\n", (string) $note->summary) as $line)
                @if (trim($line) !== '')<p>{{ $line }}</p>@endif
            @endforeach
            @foreach ($note->observations as $observation)
                <p><strong>Observation by {{ $observation->author->full_name }}:</strong> {{ $observation->observation }}
                    @if ($observation->recommendation) <strong>Recommendation:</strong> {{ $observation->recommendation }} @endif</p>
            @endforeach
        </div>
    @empty
        <p>No notes yet.</p>
    @endforelse
</body>
</html>
