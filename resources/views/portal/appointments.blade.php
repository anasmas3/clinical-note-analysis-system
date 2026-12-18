{{-- Patient portal: my appointments, with cancelling up to 24 hours before (SDD screen 23, FR-51). --}}
<x-app-layout title="My Appointments">
    <div class="page-header">
        <div class="page-header-left">
            <h1>My appointments</h1>
            <p>You can cancel up to 24 hours before. After that, call the clinic.</p>
        </div>
        <a href="{{ route('portal.book') }}" class="btn btn-primary">Book an appointment</a>
    </div>

    @include('partials.form-errors')

    <div class="card mb-lg">
        <div class="card-header"><h3>Coming up</h3></div>
        <div class="card-body" style="padding-top: 4px;">
            @forelse ($upcoming as $appointment)
                <div class="list-row appt-row">
                    <span class="list-row-icon"><x-icon name="calendar" /></span>
                    <div class="list-row-main">
                        <div class="list-row-title">{{ $appointment->when() }} with {{ $appointment->doctor->full_name }}</div>
                        <div class="list-row-sub">{{ $appointment->reason }}</div>
                    </div>
                    @if ($booking->patientCanCancel($appointment))
                        <form method="POST" action="{{ route('portal.appointments.cancel', $appointment->id) }}"
                              onsubmit="return confirm('Cancel your appointment on {{ $appointment->when() }}?')">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm">Cancel</button>
                        </form>
                    @else
                        <span class="text-secondary text-small">Less than 24 hours to go. Call the clinic to cancel.</span>
                    @endif
                </div>
            @empty
                <div class="empty-state"><p>No appointments coming up. <a href="{{ route('portal.book') }}">Book one</a>.</p></div>
            @endforelse
        </div>
    </div>

    @if ($earlier->isNotEmpty())
        <div class="card">
            <div class="card-header"><h3>Earlier and cancelled</h3></div>
            <div class="table-container" style="border: none;">
                <table class="data-table">
                    <thead><tr><th>Date and time</th><th>Doctor</th><th>Reason</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($earlier as $appointment)
                            <tr>
                                <td>{{ $appointment->when() }}</td>
                                <td>{{ $appointment->doctor->full_name }}</td>
                                <td>{{ $appointment->reason }}</td>
                                <td>@include('appointments.partials.status')</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-app-layout>
