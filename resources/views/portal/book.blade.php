{{-- Patient portal: book an appointment (SDD screen 23, FR-49). --}}
@php $max = \App\Services\AppointmentService::MAX_UPCOMING; @endphp
<x-app-layout title="Book an Appointment">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Book an appointment</h1>
            <p>Choose a doctor and a day, then one of the free times. Your booking is confirmed straight away.</p>
        </div>
    </div>

    @include('partials.form-errors')

    @if ($upcoming >= $max)
        <div class="card" style="max-width: 760px;">
            <div class="empty-state">
                <p>You already have {{ $max }} upcoming appointments, the most you can have at once. <a href="{{ route('portal.appointments') }}">Cancel one</a> to book another.</p>
            </div>
        </div>
    @elseif ($doctors->isEmpty())
        <div class="card" style="max-width: 760px;">
            <div class="empty-state"><p>No doctor has opened their diary yet. Call the clinic to book.</p></div>
        </div>
    @else
        <div class="card" style="max-width: 760px;">
            <div class="card-body">
                @include('appointments.partials.pick-day', ['action' => route('portal.book')])

                @if ($doctor && $date)
                    <form method="POST" action="{{ route('portal.book.store') }}" class="mt-md">
                        @csrf
                        <input type="hidden" name="doctor" value="{{ $doctor->id }}">
                        <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                        @include('appointments.partials.slots')
                        @if ($slots !== [])
                            <div class="form-group">
                                <label for="reason" class="form-label">Reason for your visit <span class="required">*</span></label>
                                <input id="reason" name="reason" type="text" class="form-input" maxlength="255" required value="{{ old('reason') }}" placeholder="For example, a check of my blood pressure">
                                <x-input-error :messages="$errors->get('reason')" />
                            </div>
                            <div class="flex gap-sm flex-wrap">
                                <button type="submit" class="btn btn-primary">Book this time</button>
                            </div>
                            <p class="form-hint mt-sm">You can cancel up to 24 hours before. You have {{ $upcoming }} of {{ $max }} upcoming {{ Str::plural('appointment', $max) }}.</p>
                        @endif
                    </form>
                @endif
            </div>
        </div>
    @endif
</x-app-layout>
