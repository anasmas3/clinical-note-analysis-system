{{-- Patient profile and timeline (SDD screen 5, FR-13, FR-37): details, allergies, open alerts, the vital-signs chart and a timeline of notes, diagnoses, medications and observations. --}}
@php
    use App\Models\Allergy;

    $vitalNames = ['bp' => 'Blood pressure', 'hr' => 'Heart rate', 'temp' => 'Temperature', 'spo2' => 'Oxygen saturation', 'rr' => 'Respiratory rate', 'glucose' => 'Blood glucose'];
@endphp
<x-app-layout title="Patient Record">
    <div class="page-header">
        <div class="page-header-left">
            <h1>{{ $patient->fullName() }}</h1>
            <p>MRN {{ $patient->mrn }}. {{ ucfirst($patient->gender) }}, {{ $patient->age() }} years old, born {{ $patient->date_of_birth->format('j M Y') }}. Blood type {{ $patient->blood_type ?? 'not known' }}.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="flex gap-sm mb-md flex-wrap">
        <a href="{{ route('notes.create', ['patient' => $patient->id]) }}" class="btn btn-primary">New note for this patient</a>
        <a href="{{ route('patients.edit', $patient) }}" class="btn btn-secondary">Edit details</a>
        <a href="{{ route('patients.summary', $patient) }}" class="btn btn-ghost"><x-icon name="report" /> Summary as PDF</a>
    </div>

    <div class="dash-grid">
        <div class="dash-stack span-4">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Allergies</h3>
                        <p>New notes are checked against these.</p>
                    </div>
                </div>
                <div class="card-body" style="padding-top: 4px;">
                    @forelse ($patient->allergies as $allergy)
                        <div class="list-row">
                            <div class="list-row-main">
                                <div class="list-row-title">{{ ucfirst($allergy->substance) }}</div>
                                <div class="list-row-sub">{{ ucfirst($allergy->severity) }} reaction</div>
                            </div>
                            <form method="POST" action="{{ route('patients.allergies.destroy', [$patient, $allergy]) }}" onsubmit="return confirm('Remove the allergy to {{ e($allergy->substance) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-sm" aria-label="Remove the allergy to {{ $allergy->substance }}">Remove</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-secondary text-small">No allergies recorded.</p>
                    @endforelse

                    <form method="POST" action="{{ route('patients.allergies.store', $patient) }}" class="mt-md">
                        @csrf
                        <div class="form-group">
                            <label for="substance" class="form-label">Add an allergy</label>
                            <input id="substance" name="substance" class="form-input" maxlength="100" placeholder="For example penicillin" value="{{ old('substance') }}" required>
                        </div>
                        <div class="flex gap-sm">
                            <select name="severity" class="form-select" aria-label="Reaction severity" required>
                                @foreach (Allergy::SEVERITIES as $severity)
                                    <option value="{{ $severity }}" @selected(old('severity', 'moderate') === $severity)>{{ ucfirst($severity) }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-secondary">Add</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Latest vital signs</h3>
                        <p>The most recent value of each, from the notes.</p>
                    </div>
                </div>
                <div class="card-body" style="padding-top: 4px;">
                    @forelse ($latestVitals as $vital)
                        <div class="list-row">
                            <div class="list-row-main">
                                <div class="list-row-title">{{ $vitalNames[$vital->type] }}: {{ $vital->value }} {{ $vital->unit }}</div>
                                <div class="list-row-sub">{{ $vital->recorded_at->format('j M Y, H:i') }}</div>
                            </div>
                            @if ($vital->is_abnormal)
                                <span class="badge badge-warning">Abnormal</span>
                            @endif
                        </div>
                    @empty
                        <p class="text-secondary text-small">Vital signs written in notes appear here.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="dash-stack span-8">
            @if ($alerts->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h3>Open alerts</h3></div>
                    <div class="card-body" style="padding-top: 4px;">
                        @foreach ($alerts as $alert)
                            <div class="critical-alert-item severity-{{ $alert->severity }}">
                                <strong>{{ $alert->message }}</strong>
                                <span class="text-secondary">({{ $alert->severity }}, {{ $alert->created_at->format('j M Y') }})</span>
                                <a href="{{ route('notes.review', $alert->note_id) }}">Open the note</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Vital signs over time</h3>
                        <p>One point per note. Hover a point for its value.</p>
                    </div>
                </div>
                <div class="card-body">
                    <x-line-chart :labels="$chart['labels']" :series="$chart['series']" label="Vital signs of {{ $patient->fullName() }} over time" />
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Timeline</h3>
                        <p>Notes with the diagnoses, medications and observations in each, newest first.</p>
                    </div>
                    <span class="badge badge-neutral">{{ $notes->count() }} {{ Str::plural('note', $notes->count()) }}</span>
                </div>
                <div class="card-body">
                    @forelse ($notes as $note)
                        @php
                            $diagnoses = $note->entities->filter(fn ($e) => in_array($e->category, ['diagnosis', 'history'], true) && $e->term?->category === 'diagnosis')->unique('term_id');
                            $medications = $note->entities->whereIn('category', ['medication', 'treatment_plan'])->filter(fn ($e) => $e->term?->category === 'medication')->sortByDesc(fn ($e) => $e->value !== null)->unique('term_id')->sortBy('start_pos');
                        @endphp
                        <article class="timeline-item">
                            <div class="timeline-date">
                                <strong>{{ $note->created_at->format('j M Y') }}</strong>
                                <span>{{ $note->created_at->format('H:i') }}</span>
                            </div>
                            <div class="timeline-body">
                                <a href="{{ route('notes.review', $note) }}" class="timeline-title">{{ ucfirst($note->note_type) }} note by {{ $note->author->full_name }}</a>
                                @include('partials.note-status', ['status' => $note->status])
                                @if ($note->open_alerts_count > 0)
                                    <span class="badge badge-error">{{ $note->open_alerts_count }} open {{ Str::plural('alert', $note->open_alerts_count) }}</span>
                                @endif
                                @if ($diagnoses->isNotEmpty())
                                    <p><strong>Diagnoses:</strong> {{ $diagnoses->map(fn ($e) => $e->term->term.($e->term->icd10_code ? ' ('.$e->term->icd10_code.')' : ''))->implode(', ') }}.</p>
                                @endif
                                @if ($medications->isNotEmpty())
                                    <p><strong>Medications:</strong> {{ $medications->map(fn ($e) => trim($e->term->term.' '.$e->value.' '.$e->unit.' '.$e->frequency))->implode(', ') }}.</p>
                                @endif
                                @if ($diagnoses->isEmpty() && $medications->isEmpty())
                                    <p class="text-secondary">{{ Str::limit(Str::before((string) $note->summary, "\n"), 110) ?: 'No diagnoses or medications recognised.' }}</p>
                                @endif
                                @foreach ($note->observations->sortBy('created_at') as $observation)
                                    <div class="timeline-observation">
                                        <strong>Observation by {{ $observation->author->full_name }}:</strong> {{ $observation->observation }}
                                        @if ($observation->recommendation) <br><strong>Recommendation:</strong> {{ $observation->recommendation }} @endif
                                    </div>
                                @endforeach
                            </div>
                        </article>
                    @empty
                        <div class="empty-state">
                            <p>No notes yet. <a href="{{ route('notes.create', ['patient' => $patient->id]) }}">Write the first note</a>.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
