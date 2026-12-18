{{-- Book for a patient who calls or walks in (SDD screen 22, FR-50). --}}
@php $isAdmin = Auth::user()->isAdmin(); @endphp
<x-app-layout title="Book for a Patient">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Book for a patient</h1>
            <p>For a patient who calls or walks in. Choose the patient, {{ $isAdmin ? 'the doctor' : 'a day' }} and a free time.</p>
        </div>
        <a href="{{ route('appointments.index') }}" class="btn btn-secondary">Back to appointments</a>
    </div>

    @include('partials.form-errors')

    <div class="card" style="max-width: 760px;">
        <div class="card-body">
            @if (! $isAdmin && ! $hasHours)
                <div class="empty-state">
                    <p>You have no working hours yet, so there are no times to book. <a href="{{ route('schedule') }}">Set your hours</a> first.</p>
                </div>
            @else
                @include('appointments.partials.pick-day', [
                    'action' => route('appointments.create'),
                    'chooseDoctor' => $isAdmin,
                ])

                @if ($doctor && $date)
                    <form method="POST" action="{{ route('appointments.store') }}" class="mt-md">
                        @csrf
                        <input type="hidden" name="who" value="{{ $who }}">
                        @if ($isAdmin)<input type="hidden" name="doctor" value="{{ $doctor->id }}">@endif
                        <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                        @include('appointments.partials.slots')
                        @if ($slots !== [])
                            <div class="form-group">
                                <label for="reason" class="form-label">Reason for the visit <span class="required">*</span></label>
                                <input id="reason" name="reason" type="text" class="form-input" maxlength="255" required value="{{ old('reason') }}" placeholder="For example, follow-up of blood pressure">
                                <x-input-error :messages="$errors->get('reason')" />
                            </div>
                            @if ($who === '')
                                <p class="form-hint">Choose the patient above before booking.</p>
                            @endif
                            <button type="submit" class="btn btn-primary" @disabled($who === '')>Book this time</button>
                        @endif
                    </form>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
