{{-- New or edit patient record (FR-13). The MRN is given by CNAS when the record is created. --}}
@php
    $editing = $patient->exists;
@endphp
<x-app-layout :title="$editing ? 'Edit Patient' : 'New Patient'">
    <div class="page-header">
        <div class="page-header-left">
            <h1>{{ $editing ? 'Edit '.$patient->fullName() : 'New patient' }}</h1>
            <p>{{ $editing ? 'MRN '.$patient->mrn.'. Allergies are changed on the patient\'s page.' : 'CNAS gives the patient a medical record number (MRN) when you save. Add allergies on the next page.' }}</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="card" style="max-width: 760px;">
        <div class="card-body">
            <form method="POST" action="{{ $editing ? route('patients.update', $patient) : route('patients.store') }}">
                @csrf
                @if ($editing) @method('PATCH') @endif

                <div class="form-grid">
                    <div class="form-group">
                        <label for="first_name" class="form-label">First name <span class="required">*</span></label>
                        <input id="first_name" name="first_name" class="form-input" required maxlength="60" value="{{ old('first_name', $patient->first_name) }}">
                    </div>
                    <div class="form-group">
                        <label for="last_name" class="form-label">Last name <span class="required">*</span></label>
                        <input id="last_name" name="last_name" class="form-input" required maxlength="60" value="{{ old('last_name', $patient->last_name) }}">
                    </div>
                    <div class="form-group">
                        <label for="gender" class="form-label">Gender <span class="required">*</span></label>
                        <select id="gender" name="gender" class="form-select" required>
                            <option value="">Choose</option>
                            @foreach (['female' => 'Female', 'male' => 'Male'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('gender', $patient->gender) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="date_of_birth" class="form-label">Date of birth <span class="required">*</span></label>
                        <input id="date_of_birth" name="date_of_birth" type="date" class="form-input" required max="{{ now()->toDateString() }}"
                            value="{{ old('date_of_birth', $patient->date_of_birth?->toDateString()) }}">
                    </div>
                    <div class="form-group">
                        <label for="blood_type" class="form-label">Blood type</label>
                        <select id="blood_type" name="blood_type" class="form-select">
                            <option value="">Not known</option>
                            @foreach (\App\Http\Controllers\PatientController::BLOOD_TYPES as $type)
                                <option value="{{ $type }}" @selected(old('blood_type', $patient->blood_type) === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex gap-sm mt-md">
                    <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create patient' }}</button>
                    <a href="{{ $editing ? route('patients.show', $patient) : route('patients.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
