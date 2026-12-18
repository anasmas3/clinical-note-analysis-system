{{-- Patient profile and timeline (SDD screen 5, FR-13, FR-37): details, allergies, open alerts, notes and recent vital signs. --}}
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
                <div class="card-header"><h3>Recent vital signs</h3></div>
                <div class="card-body" style="padding-top: 4px;">
                    @forelse ($vitals as $vital)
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
                        <h3>Notes</h3>
                        <p>Newest first.</p>
                    </div>
                    <span class="badge badge-neutral">{{ $notes->count() }} {{ Str::plural('note', $notes->count()) }}</span>
                </div>
                <div class="card-body" style="padding-top: 4px;">
                    @forelse ($notes as $note)
                        <a href="{{ route('notes.review', $note) }}" class="list-row list-row-link">
                            <span class="list-row-icon"><x-icon name="notes" /></span>
                            <div class="list-row-main">
                                <div class="list-row-title">{{ ucfirst($note->note_type) }} note, {{ $note->created_at->format('j M Y, H:i') }}</div>
                                <div class="list-row-sub">
                                    By {{ $note->author->full_name }}.
                                    {{ Str::limit(Str::before((string) $note->summary, "\n"), 110) }}
                                </div>
                            </div>
                            @if ($note->open_alerts_count > 0)
                                <span class="badge badge-error">{{ $note->open_alerts_count }} {{ Str::plural('alert', $note->open_alerts_count) }}</span>
                            @endif
                            @include('partials.note-status', ['status' => $note->status])
                        </a>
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
