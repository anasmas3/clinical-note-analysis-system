{{-- Doctor and Nurse dashboard: note and alert figures, the latest notes, and a way to start a new note. --}}
@php
    $isDoctor = Auth::user()->hasRole('doctor');
@endphp
<x-app-layout title="Clinical Workspace Dashboard">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Hello, {{ Auth::user()->firstName() }}</h1>
            <p>{{ now()->format('l, j F') }}. Your clinical workspace.</p>
        </div>
    </div>

    <div class="dash-grid">
        <div class="stat-card span-4">
            <div class="stat-card-label">Your notes analysed</div>
            <div class="stat-card-value">{{ $myAnalysed }}</div>
            <p class="stat-card-note">Notes you wrote that CNAS has read and marked.</p>
        </div>
        <div class="stat-card span-4">
            <div class="stat-card-label">Open alerts</div>
            <div class="stat-card-value">{{ $openAlerts }} @if ($highAlerts > 0)<span class="badge badge-error">{{ $highAlerts }} high</span>@endif</div>
            <p class="stat-card-note">Critical findings, abnormal vital signs and drug-allergy conflicts. @if ($isDoctor) <a href="{{ route('alerts.index') }}">Acknowledge them</a> @else Doctors acknowledge them. @endif</p>
        </div>
        <div class="stat-card span-4">
            <div class="stat-card-label">Waiting for review</div>
            <div class="stat-card-value">{{ $toReview }}</div>
            <p class="stat-card-note">Analysed notes whose findings no doctor has checked yet.</p>
        </div>

        <div class="card span-8">
            <div class="card-header">
                <div>
                    <h3>Latest notes</h3>
                    <p>CNAS suggests; you decide. Check each note's findings before relying on them.</p>
                </div>
                <a href="{{ route('search') }}" class="btn btn-secondary btn-sm">Search notes</a>
            </div>
            <div class="card-body" style="padding-top: 4px;">
                @forelse ($recentNotes as $note)
                    <a href="{{ route('notes.review', $note) }}" class="list-row list-row-link">
                        <span class="list-row-icon"><x-icon name="notes" /></span>
                        <div class="list-row-main">
                            <div class="list-row-title">{{ $note->patient->fullName() }}, {{ $note->note_type }} note</div>
                            <div class="list-row-sub">By {{ $note->author->full_name }}, {{ $note->created_at->format('j M Y') }}. {{ Str::limit(Str::before((string) $note->summary, "\n"), 80) }}</div>
                        </div>
                        @include('partials.note-status', ['status' => $note->status])
                    </a>
                @empty
                    <div class="empty-state"><p>No notes yet. Write the first one with "New note".</p></div>
                @endforelse
            </div>
        </div>

        <div class="dash-stack span-4">
            <div class="feature-card">
                <h2>Start with a note</h2>
                <p>Type a note or upload a file or scan, then check what CNAS finds in it.</p>
                <div class="feature-card-action">
                    <a href="{{ route('notes.create') }}" class="btn btn-glass">New note</a>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>This week</h3>
                    @if ($isDoctor)<a href="{{ route('appointments.index') }}" class="btn btn-secondary btn-sm">Appointments</a>@endif
                </div>
                <div class="card-body" style="padding-top: 8px;">
                    @include('partials.week-strip')
                    @if ($isDoctor)
                        @forelse ($today as $appointment)
                            <div class="list-row">
                                <span class="list-row-icon"><x-icon name="calendar" /></span>
                                <div class="list-row-main">
                                    <div class="list-row-title">{{ $appointment->startsAt()->format('H:i') }}, {{ $appointment->patientName() }}</div>
                                    <div class="list-row-sub">{{ $appointment->reason }}</div>
                                </div>
                                @include('appointments.partials.status')
                            </div>
                        @empty
                            <p class="stat-card-note">No appointments today. Days with a dot have bookings.</p>
                        @endforelse
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
