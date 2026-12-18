{{-- Alerts (SDD screen 9, FR-32): open alerts by severity; the Doctor acknowledges each one. --}}
@php
    $badges = ['high' => 'badge-error', 'medium' => 'badge-warning', 'low' => 'badge-info'];
    $typeNames = ['high_bp' => 'Blood pressure', 'low_spo2' => 'Oxygen saturation', 'fever' => 'Fever', 'abnormal_hr' => 'Heart rate', 'drug_allergy' => 'Drug and allergy', 'critical_term' => 'Critical finding'];
@endphp
<x-app-layout title="Alerts">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Alerts</h1>
            <p>Raised by the analysis of notes. Acknowledge an alert once you have dealt with it; CNAS records who did and when.</p>
        </div>
    </div>

    <div class="dash-grid mb-md">
        @foreach (['high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $level => $label)
            <a href="{{ route('alerts.index', ['severity' => $severity === $level ? null : $level]) }}" class="stat-card span-4 stat-card-link {{ $severity === $level ? 'is-selected' : '' }}">
                <div class="stat-card-label">{{ $label }} severity</div>
                <div class="stat-card-value">{{ $openCounts[$level] ?? 0 }} <span class="badge {{ $badges[$level] }}">open</span></div>
                <p class="stat-card-note">{{ $severity === $level ? 'Showing only these. Click again to show all.' : 'Click to show only these.' }}</p>
            </a>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header">
            <div class="tabs" role="group" aria-label="Which alerts to show">
                <a href="{{ route('alerts.index', ['severity' => $severity]) }}" class="tab {{ $show === 'open' ? 'active' : '' }}">Open</a>
                <a href="{{ route('alerts.index', ['show' => 'acknowledged', 'severity' => $severity]) }}" class="tab {{ $show === 'acknowledged' ? 'active' : '' }}">Acknowledged</a>
            </div>
            <span class="badge badge-neutral">{{ $alerts->total() }} {{ Str::plural('alert', $alerts->total()) }}</span>
        </div>
        <div class="table-container" style="border: none;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Alert</th>
                        <th>Severity</th>
                        <th>Patient</th>
                        <th>Raised</th>
                        <th>{{ $show === 'open' ? 'Action' : 'Acknowledged' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($alerts as $alert)
                        <tr>
                            <td>
                                <span class="person-name">{{ $alert->message }}</span>
                                <span class="person-sub" style="display: block;">{{ $typeNames[$alert->alert_type] ?? $alert->alert_type }}. <a href="{{ route('notes.review', $alert->note_id) }}">Open the note</a></span>
                            </td>
                            <td><span class="badge {{ $badges[$alert->severity] }}">{{ ucfirst($alert->severity) }}</span></td>
                            <td>
                                <a href="{{ route('patients.show', $alert->patient) }}">{{ $alert->patient->fullName() }}</a>
                                <span class="person-sub" style="display: block;">MRN {{ $alert->patient->mrn }}</span>
                            </td>
                            <td>{{ $alert->created_at->format('j M Y, H:i') }}</td>
                            <td>
                                @if ($alert->isOpen())
                                    <form method="POST" action="{{ route('alerts.acknowledge', $alert) }}">@csrf <button type="submit" class="btn btn-secondary btn-sm">Acknowledge</button></form>
                                @else
                                    {{ $alert->acknowledgedBy?->full_name ?? 'A former user' }}
                                    <span class="person-sub" style="display: block;">{{ $alert->acknowledged_at->format('j M Y, H:i') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><p>{{ $show === 'open' ? 'No open alerts. New ones appear here when a note is analysed.' : 'No alerts have been acknowledged yet.' }}</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-md">{{ $alerts->links('partials.pagination') }}</div>
</x-app-layout>
