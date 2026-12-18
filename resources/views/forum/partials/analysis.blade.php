{{--
    An analysis attached to a forum thread (FR-43, NFR-11). Built only from the findings, never from the
    note text, so the patient's name, MRN, national ID and date of birth can't appear. The age is shown
    as a ten-year band.
--}}
@php
    use App\Services\FhirMapper;

    $findings = $note->entities->where('is_negated', false);
    $diagnoses = $findings->whereIn('category', ['diagnosis', 'history'])->filter(fn ($e) => $e->term === null || $e->term->category === 'diagnosis')->unique(fn ($e) => $e->term_id ?? mb_strtolower($e->entity_text));
    $medications = $findings->whereIn('category', ['medication', 'treatment_plan'])->filter(fn ($e) => $e->term?->category === 'medication')
        ->sortByDesc(fn ($e) => $e->value !== null)->unique('term_id')->sortBy('start_pos');
    $symptoms = $findings->where('category', 'symptom')->unique(fn ($e) => $e->term_id ?? mb_strtolower($e->entity_text));
    $abnormal = $note->vitalSigns->where('is_abnormal', true)->unique(fn ($v) => $v->type.$v->value);
    $decade = intdiv($note->patient->age(), 10) * 10;
@endphp
<section class="anon-analysis" aria-label="Attached analysis">
    <div class="anon-analysis-head">
        <div>
            <strong>Attached analysis</strong>
            <span class="text-secondary">{{ ucfirst($note->note_type) }} note, {{ $note->created_at->format('F Y') }}. {{ ucfirst($note->patient->gender) }} patient, {{ $decade }} to {{ $decade + 9 }} years old.</span>
        </div>
        <span class="badge badge-neutral"><x-icon name="shield" /> No patient identifiers</span>
    </div>
    <dl class="anon-analysis-list">
        <dt>Diagnoses</dt>
        <dd>{{ $diagnoses->map(fn ($e) => ($e->term->term ?? $e->entity_text).($e->term?->icd10_code ? " ({$e->term->icd10_code})" : ''))->implode(', ') ?: 'None found.' }}</dd>
        <dt>Medications</dt>
        <dd>{{ $medications->map(fn ($e) => trim($e->term->term.' '.FhirMapper::dose($e)))->implode(', ') ?: 'None found.' }}</dd>
        <dt>Symptoms</dt>
        <dd>{{ $symptoms->map(fn ($e) => $e->term->term ?? $e->entity_text)->implode(', ') ?: 'None found.' }}</dd>
        <dt>Abnormal vital signs</dt>
        <dd>{{ $abnormal->map(fn ($v) => FhirMapper::VITALS[$v->type][1].' '.$v->value.' '.$v->unit)->implode(', ') ?: 'None.' }}</dd>
        @if ($note->alerts->isNotEmpty())
            <dt>Alerts</dt>
            <dd>{{ $note->alerts->pluck('message')->unique()->implode('. ') }}.</dd>
        @endif
    </dl>
</section>
