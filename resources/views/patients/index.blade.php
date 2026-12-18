{{-- Patient list (SDD screen 4, FR-13). --}}
<x-app-layout title="Patients">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Patients</h1>
            <p>Find a patient by name or MRN, or add a new record.</p>
        </div>
    </div>

    <div class="filter-panel">
        <div>
            <form method="GET" action="{{ route('patients.index') }}" class="search-bar">
                <div class="search-input-wrapper">
                    <span class="search-icon"><x-icon name="search" /></span>
                    <input type="search" name="q" value="{{ $q }}" class="form-input" placeholder="Search by name or MRN" aria-label="Search by name or MRN">
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn btn-secondary">Search</button>
                    @if ($q !== '')
                        <a href="{{ route('patients.index') }}" class="btn btn-link">Clear</a>
                    @endif
                    <a href="{{ route('patients.create') }}" class="btn btn-primary">New patient</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Patient records</h3>
            <span class="badge badge-neutral">{{ $patients->total() }} {{ Str::plural('patient', $patients->total()) }}</span>
        </div>
        <div class="table-container" style="border: none;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Age and gender</th>
                        <th>Blood type</th>
                        <th>Allergies</th>
                        <th>Last note</th>
                        <th>Open alerts</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($patients as $patient)
                        <tr>
                            <td>
                                <a href="{{ route('patients.show', $patient) }}" class="person">
                                    <span class="avatar avatar-sm" aria-hidden="true">{{ mb_substr($patient->first_name, 0, 1) }}{{ mb_substr($patient->last_name, 0, 1) }}</span>
                                    <span>
                                        <span class="person-name">{{ $patient->fullName() }}</span>
                                        <span class="person-sub">MRN {{ $patient->mrn }}</span>
                                    </span>
                                </a>
                            </td>
                            <td>{{ $patient->age() }}, {{ $patient->gender }}</td>
                            <td>{{ $patient->blood_type ?? '–' }}</td>
                            <td>{{ $patient->allergies_count ?: 'None recorded' }}</td>
                            <td>{{ $patient->notes_max_created_at ? \Illuminate\Support\Carbon::parse($patient->notes_max_created_at)->format('j M Y') : 'No notes yet' }}</td>
                            <td>
                                @if ($patient->open_alerts_count > 0)
                                    <span class="badge badge-error">{{ $patient->open_alerts_count }} open</span>
                                @else
                                    <span class="text-secondary">None</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><p>No patient matches "{{ $q }}". Check the MRN, or <a href="{{ route('patients.create') }}">add a new patient</a>.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-md">{{ $patients->links('partials.pagination') }}</div>
</x-app-layout>
