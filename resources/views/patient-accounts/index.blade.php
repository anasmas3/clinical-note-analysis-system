{{-- Patient accounts and linking (FR-47). Doctors and the admin link an account after checking the ID card. --}}
<x-app-layout title="Patient Accounts">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Patient accounts</h1>
            <p>Patients who signed up for the portal. Link each account to its clinic record when the patient shows their national ID card.</p>
        </div>
    </div>

    <div class="filter-panel">
        <form method="GET" action="{{ route('patient-accounts.index') }}" class="search-bar">
            <div class="search-input-wrapper">
                <span class="search-icon"><x-icon name="search" /></span>
                <input type="search" name="q" value="{{ $q }}" class="form-input" placeholder="Search by name, email, phone or national ID" aria-label="Search by name, email, phone or national ID">
            </div>
            <div class="filter-group">
                <select name="show" class="form-select" aria-label="Show" onchange="this.form.submit()">
                    <option value="unlinked" @selected($show === 'unlinked')>Not linked yet</option>
                    <option value="linked" @selected($show === 'linked')>Linked</option>
                    <option value="all" @selected($show === 'all')>All accounts</option>
                </select>
                <button type="submit" class="btn btn-secondary">Search</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-container" style="border: none;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>National ID</th>
                        <th>Date of birth</th>
                        <th>Phone</th>
                        <th>Clinic record</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>
                                <div class="person-name">{{ $account->full_name }}</div>
                                <div class="person-sub">{{ $account->email }}</div>
                            </td>
                            <td>{{ $account->national_id ?? '–' }}</td>
                            <td>{{ $account->date_of_birth?->format('j M Y') ?? '–' }}</td>
                            <td>{{ $account->phone ?? '–' }}</td>
                            <td>
                                @if ($account->patientRecord)
                                    <span class="badge badge-success">MRN {{ $account->patientRecord->mrn }}</span>
                                @elseif (! $account->isActive())
                                    <span class="text-secondary">{{ $account->statusLabel() }}</span>
                                @else
                                    <a href="{{ route('patient-accounts.link', $account) }}" class="btn btn-sm btn-primary">Link record</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><p>
                            @if ($q !== '')
                                No patient account matches "{{ $q }}".
                            @elseif ($show === 'unlinked')
                                Every patient account is linked to a record.
                            @else
                                No patient accounts here.
                            @endif
                        </p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-md">{{ $accounts->links('partials.pagination') }}</div>
</x-app-layout>
