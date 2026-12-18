{{-- Appointments for staff (SDD screen 22, FR-50 to FR-52). A doctor sees their own; the admin sees everyone's. --}}
@php
    $isAdmin = Auth::user()->isAdmin();
    $isDoctor = Auth::user()->hasRole('doctor');
@endphp
<x-app-layout title="Appointments">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Appointments</h1>
            <p>{{ $isAdmin ? 'Every booking at the clinic.' : 'Your bookings.' }} Patients' bookings are confirmed straight away.</p>
        </div>
        <a href="{{ route('appointments.create') }}" class="btn btn-primary">Book for a patient</a>
    </div>

    @include('partials.form-errors')

    @if ($toMark > 0 && $when !== 'past')
        <div class="alert alert-warning" role="status">
            <div class="alert-content">{{ $toMark }} {{ Str::plural('visit', $toMark) }} {{ $toMark === 1 ? 'has' : 'have' }} started but {{ $toMark === 1 ? 'is' : 'are' }} not marked as completed or no-show yet. <a href="{{ route('appointments.index', ['when' => 'past', 'status' => 'confirmed']) }}">Mark them</a>.</div>
        </div>
    @endif

    <div class="filter-panel">
        <form method="GET" action="{{ route('appointments.index') }}" class="search-bar">
            <div class="filter-group">
                <select name="when" class="form-select" aria-label="Show" onchange="this.form.submit()">
                    <option value="upcoming" @selected($when === 'upcoming')>Upcoming</option>
                    <option value="past" @selected($when === 'past')>Started or past</option>
                    <option value="all" @selected($when === 'all')>All dates</option>
                </select>
                <select name="status" class="form-select" aria-label="Status" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\Appointment::STATUS_LABELS as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="btn btn-secondary">Show</button></noscript>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-container" style="border: none;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date and time</th>
                        <th>Patient</th>
                        @if ($isAdmin)<th>Doctor</th>@endif
                        <th>Reason</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($appointments as $appointment)
                        @php
                            $account = $appointment->patientUser;
                            $record = $appointment->patient ?? $account?->patientRecord;
                            $started = ! $appointment->startsAt()->isFuture();
                        @endphp
                        <tr>
                            <td>{{ $appointment->when() }}</td>
                            <td>
                                <div class="person-name">{{ $appointment->patientName() }}</div>
                                @if ($record)
                                    <div class="person-sub">MRN {{ $record->mrn }}</div>
                                @elseif ($account)
                                    <a href="{{ route('patient-accounts.link', ['user' => $account, 'back' => 'appointments']) }}" class="person-sub">Not linked yet. Link record</a>
                                @endif
                            </td>
                            @if ($isAdmin)<td>{{ $appointment->doctor->full_name }}</td>@endif
                            <td>{{ $appointment->reason }}</td>
                            <td>@include('appointments.partials.status')</td>
                            <td class="text-right">
                                <div class="row-actions">
                                    @if ($appointment->status === 'confirmed' && $started)
                                        @foreach (['completed' => 'Completed', 'no_show' => 'No-show'] as $value => $label)
                                            <form method="POST" action="{{ route('appointments.status', $appointment) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="{{ $value }}">
                                                <button type="submit" class="btn btn-sm {{ $value === 'completed' ? 'btn-secondary' : 'btn-ghost' }}">{{ $label }}</button>
                                            </form>
                                        @endforeach
                                    @elseif ($appointment->status === 'confirmed')
                                        <form method="POST" action="{{ route('appointments.cancel', $appointment) }}"
                                              onsubmit="return confirm('Cancel the appointment of {{ addslashes($appointment->patientName()) }} on {{ $appointment->when() }}? Let the patient know by phone.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-ghost">Cancel</button>
                                        </form>
                                    @endif
                                    @if ($isDoctor && $appointment->patient_id && in_array($appointment->status, ['confirmed', 'completed'], true) && $started)
                                        <a href="{{ route('notes.create', ['appointment' => $appointment->id]) }}" class="btn btn-sm btn-primary">Write note</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isAdmin ? 6 : 5 }}"><div class="empty-state"><p>
                            @if ($when === 'upcoming')
                                No appointments coming up. Patients book from their portal, or you can <a href="{{ route('appointments.create') }}">book for a patient</a>.
                            @else
                                No appointments match these filters.
                            @endif
                        </p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-md">{{ $appointments->links('partials.pagination') }}</div>
</x-app-layout>
