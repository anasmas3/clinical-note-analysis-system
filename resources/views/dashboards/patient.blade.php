{{-- Patient portal overview (SDD screen 23): link status, upcoming appointments and records. --}}
<x-app-layout title="Patient Portal">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Hello, {{ Auth::user()->firstName() }}</h1>
            <p>{{ now()->format('l, j F') }}. Your patient portal.</p>
        </div>
    </div>

    <div class="dash-grid">
        <div class="feature-card span-5">
            @if ($upcoming->isNotEmpty())
                @php $next = $upcoming->first(); @endphp
                <h2>Your next visit</h2>
                <p>{{ $next->startsAt()->format('l j F') }} at {{ $next->startsAt()->format('H:i') }} with {{ $next->doctor->full_name }}. {{ $next->reason }}</p>
                <div class="feature-card-action">
                    <a href="{{ route('portal.appointments') }}" class="btn btn-glass">My appointments</a>
                </div>
            @else
                <h2>Book a visit</h2>
                <p>Choose a doctor and one of their free times. Your booking is confirmed straight away.</p>
                <div class="feature-card-action">
                    <a href="{{ route('portal.book') }}" class="btn btn-glass">Book an appointment</a>
                </div>
            @endif
        </div>

        <div class="card span-4">
            <div class="card-header"><h3>This week</h3></div>
            <div class="card-body" style="padding-top: 8px;">
                @include('partials.week-strip')
                <p class="stat-card-note">
                    {{ $upcoming->count() }} upcoming {{ Str::plural('appointment', $upcoming->count()) }}, of {{ \App\Services\AppointmentService::MAX_UPCOMING }} you can have at once.
                    @if ($upcoming->count() < \App\Services\AppointmentService::MAX_UPCOMING && $upcoming->isNotEmpty()) <a href="{{ route('portal.book') }}">Book another</a>. @endif
                </p>
            </div>
        </div>

        <div class="card span-3">
            <div class="card-header"><h3>My records</h3></div>
            <div class="card-body" style="padding-top: 8px;">
                @if ($record)
                    <div class="list-row">
                        <span class="list-row-icon"><x-icon name="records" /></span>
                        <div class="list-row-main">
                            <div class="list-row-title">MRN {{ $record->mrn }}</div>
                            <div class="list-row-sub">{{ $reviewedNotes }} reviewed {{ Str::plural('note', $reviewedNotes) }}, with your allergies, medicines and measurements.</div>
                        </div>
                    </div>
                    <a href="{{ route('portal.records') }}" class="btn btn-secondary btn-sm mt-sm">Open my records</a>
                @else
                    <div class="list-row">
                        <span class="list-row-icon"><x-icon name="shield" /></span>
                        <div class="list-row-main">
                            <div class="list-row-title">Not linked yet</div>
                            <div class="list-row-sub">At your next visit, show your national ID card. The clinic links your account, and your records appear here.</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
