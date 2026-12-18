{{-- Patient portal: my records, read-only (SDD screen 23, FR-54). Only notes a doctor has reviewed. --}}
@php
    $vitalNames = \App\Services\PatientRecordService::VITAL_NAMES;
    $noteTypes = \App\Services\PatientRecordService::NOTE_TYPES;
@endphp
<x-app-layout title="My Records">
    <div class="page-header">
        <div class="page-header-left">
            <h1>My records</h1>
            <p>What your doctors have checked and confirmed. Ask your doctor if anything is unclear.</p>
        </div>
        @if ($patient)
            <a href="{{ route('portal.records.pdf') }}" class="btn btn-primary">Download as PDF</a>
        @endif
    </div>

    @if (! $patient)
        <div class="card" style="max-width: 760px;">
            <div class="empty-state">
                <div class="empty-state-icon"><x-icon name="shield" /></div>
                <h3>Your records are not linked yet</h3>
                <p>On your next visit, show your national ID card at the clinic. A doctor or the admin links your account, and your records appear here.</p>
            </div>
        </div>
    @else
        <div class="dash-grid">
            <div class="card span-4">
                <div class="card-header"><h3>About me</h3></div>
                <div class="card-body">
                    <dl class="fact-list">
                        <div><dt>Name</dt><dd>{{ $patient->fullName() }}</dd></div>
                        <div><dt>Record number (MRN)</dt><dd>{{ $patient->mrn }}</dd></div>
                        <div><dt>Date of birth</dt><dd>{{ $patient->date_of_birth->format('j F Y') }}</dd></div>
                        <div><dt>Blood type</dt><dd>{{ $patient->blood_type ?? 'Not known' }}</dd></div>
                    </dl>
                </div>
            </div>

            <div class="card span-4">
                <div class="card-header"><h3>Allergies</h3></div>
                <div class="card-body">
                    @forelse ($allergies as $allergy)
                        <p class="record-line"><strong>{{ ucfirst($allergy->substance) }}</strong> <span class="badge {{ $allergy->severity === 'severe' ? 'badge-error' : 'badge-warning' }}">{{ ucfirst($allergy->severity) }}</span></p>
                    @empty
                        <p class="text-secondary">No allergies recorded.</p>
                    @endforelse
                </div>
            </div>

            <div class="card span-4">
                <div class="card-header"><h3>Medicines</h3></div>
                <div class="card-body">
                    @forelse ($medications as $medication)
                        <p class="record-line"><strong>{{ $medication['name'] }}</strong>@if ($medication['dose']), {{ $medication['dose'] }}@endif</p>
                    @empty
                        <p class="text-secondary">No medicines in your reviewed notes.</p>
                    @endforelse
                </div>
            </div>

            <div class="card span-6">
                <div class="card-header"><h3>Health conditions</h3></div>
                <div class="card-body">
                    @forelse ($diagnoses as $diagnosis)
                        <p class="record-line">{{ ucfirst($diagnosis) }}</p>
                    @empty
                        <p class="text-secondary">No conditions in your reviewed notes.</p>
                    @endforelse
                </div>
            </div>

            <div class="card span-6">
                <div class="card-header"><h3>Latest measurements</h3></div>
                <div class="card-body">
                    @forelse ($vitals as $vital)
                        <p class="record-line">
                            {{ $vitalNames[$vital->type] }}: <strong>{{ $vital->value }} {{ $vital->unit }}</strong>
                            <span class="text-secondary text-small">on {{ $vital->recorded_at->format('j M Y') }}</span>
                            @if ($vital->is_abnormal) <span class="badge badge-warning">Outside the normal range</span> @endif
                        </p>
                    @empty
                        <p class="text-secondary">No measurements in your reviewed notes.</p>
                    @endforelse
                </div>
            </div>

            <div class="card span-12">
                <div class="card-header"><h3>Visit summaries</h3></div>
                <div class="card-body" style="padding-top: 4px;">
                    @forelse ($notes as $note)
                        <div class="list-row">
                            <span class="list-row-icon"><x-icon name="notes" /></span>
                            <div class="list-row-main">
                                <div class="list-row-title">{{ $noteTypes[$note->note_type] }}, {{ $note->created_at->format('j F Y') }}, by {{ $note->author->full_name }}</div>
                                @foreach (explode("\n", (string) $note->summary) as $line)
                                    @if (trim($line) !== '')<div class="list-row-sub">{{ $line }}</div>@endif
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="empty-state"><p>No visit summaries yet. They appear here once your doctor has reviewed the note from your visit.</p></div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</x-app-layout>
