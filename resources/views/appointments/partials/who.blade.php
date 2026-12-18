{{-- Who the booking is for (FR-50): a patient account, or a clinic record without an account. --}}
<div class="form-group">
    <label for="who" class="form-label">Patient <span class="required">*</span></label>
    <select id="who" name="who" class="form-select">
        <option value="">Choose a patient</option>
        @if ($accounts->isNotEmpty())
            <optgroup label="Patients with a portal account">
                @foreach ($accounts as $account)
                    <option value="user:{{ $account->id }}" @selected($who === 'user:'.$account->id)>{{ $account->full_name }}, {{ $account->patientRecord ? 'MRN '.$account->patientRecord->mrn : 'ID '.$account->national_id }}</option>
                @endforeach
            </optgroup>
        @endif
        @if ($records->isNotEmpty())
            <optgroup label="Clinic records without an account">
                @foreach ($records as $record)
                    <option value="patient:{{ $record->id }}" @selected($who === 'patient:'.$record->id)>{{ $record->last_name }}, {{ $record->first_name }}, MRN {{ $record->mrn }}</option>
                @endforeach
            </optgroup>
        @endif
    </select>
    <p class="form-hint">A new patient without a record? <a href="{{ route('patients.create') }}">Add the record first</a>.</p>
</div>
