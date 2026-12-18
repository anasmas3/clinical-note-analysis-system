{{-- Link one patient account to a clinic record after the ID card check (FR-47, SDD 6.8). --}}
@php $record = old('record', $matches->count() === 1 ? (string) $matches->first()->id : ''); @endphp
<x-app-layout title="Link Patient Account">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Link {{ $account->full_name }}</h1>
            <p>Ask for the national ID card, compare it with the details below, then choose the patient's record.</p>
        </div>
        <a href="{{ request('back') === 'appointments' ? route('appointments.index') : route('patient-accounts.index') }}" class="btn btn-secondary">Back</a>
    </div>

    @include('partials.form-errors')

    <div class="dash-grid">
        <div class="card span-4">
            <div class="card-header"><h3>On the account</h3></div>
            <div class="card-body">
                <dl class="fact-list">
                    <div><dt>Name</dt><dd>{{ $account->full_name }}</dd></div>
                    <div><dt>National ID</dt><dd>{{ $account->national_id ?? 'Not given' }}</dd></div>
                    <div><dt>Date of birth</dt><dd>{{ $account->date_of_birth?->format('j F Y') ?? 'Not given' }}</dd></div>
                    <div><dt>Phone</dt><dd>{{ $account->phone ?? 'Not given' }}</dd></div>
                    <div><dt>Email</dt><dd>{{ $account->email }}</dd></div>
                </dl>
            </div>
        </div>

        <div class="card span-8">
            <div class="card-header"><h3>Choose the record</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('patient-accounts.link.store', $account) }}" data-link-form>
                    @csrf
                    <input type="hidden" name="back" value="{{ request('back', old('back')) }}">

                    <fieldset class="form-group">
                        <legend class="form-label">Patient record <span class="required">*</span></legend>
                        <div class="record-choices">
                            @foreach ($matches as $patient)
                                <label class="record-choice">
                                    <input type="radio" name="record" value="{{ $patient->id }}" @checked($record === (string) $patient->id)>
                                    <span>
                                        <strong>{{ $patient->fullName() }}</strong>, MRN {{ $patient->mrn }}
                                        <span class="person-sub">Born {{ $patient->date_of_birth->format('j F Y') }}, {{ $patient->gender }}. {{ $patient->national_id === $account->national_id ? 'Same national ID.' : 'Same date of birth.' }}</span>
                                    </span>
                                </label>
                            @endforeach
                            <label class="record-choice">
                                <input type="radio" name="record" value="new" @checked($record === 'new')>
                                <span><strong>Create a new record</strong> with a new MRN <span class="person-sub">For a patient seen here for the first time.</span></span>
                            </label>
                            @if ($others->isNotEmpty())
                                <label class="record-choice">
                                    <input type="radio" name="record" value="other" @checked($record === 'other')>
                                    <span><strong>Another record</strong>
                                        <select name="other_record" class="form-select mt-sm" aria-label="Another record">
                                            <option value="">Choose a record</option>
                                            @foreach ($others as $patient)
                                                <option value="{{ $patient->id }}" @selected((string) old('other_record') === (string) $patient->id)>{{ $patient->last_name }}, {{ $patient->first_name }}, MRN {{ $patient->mrn }}, born {{ $patient->date_of_birth->format('j M Y') }}</option>
                                            @endforeach
                                        </select>
                                    </span>
                                </label>
                            @endif
                        </div>
                        <x-input-error :messages="$errors->get('record')" />
                    </fieldset>

                    <div class="new-record" data-new-record @if ($record !== 'new') hidden @endif>
                        <p class="form-hint">The new record takes the date of birth from the account. Check the name against the ID card.</p>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="first_name" class="form-label">First name <span class="required">*</span></label>
                                <input id="first_name" name="first_name" class="form-input" maxlength="60" value="{{ old('first_name', $nameParts[0]) }}">
                            </div>
                            <div class="form-group">
                                <label for="last_name" class="form-label">Last name <span class="required">*</span></label>
                                <input id="last_name" name="last_name" class="form-input" maxlength="60" value="{{ old('last_name', $nameParts[1]) }}">
                            </div>
                            <div class="form-group">
                                <label for="gender" class="form-label">Gender <span class="required">*</span></label>
                                <select id="gender" name="gender" class="form-select">
                                    <option value="">Choose</option>
                                    <option value="female" @selected(old('gender') === 'female')>Female</option>
                                    <option value="male" @selected(old('gender') === 'male')>Male</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="blood_type" class="form-label">Blood type</label>
                                <select id="blood_type" name="blood_type" class="form-select">
                                    <option value="">Not known</option>
                                    @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $type)
                                        <option value="{{ $type }}" @selected(old('blood_type') === $type)>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <label class="form-check id-check">
                        <input type="checkbox" name="id_checked" value="1" @checked(old('id_checked'))>
                        <span>I checked the patient's national ID card in person. The ID number and date of birth match this account.</span>
                    </label>
                    <x-input-error :messages="$errors->get('id_checked')" />

                    <p class="form-hint mt-sm">Your name and the time are saved in the audit log. CNAS does not check the ID card itself.</p>
                    <button type="submit" class="btn btn-primary mt-sm">Link account</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // The new-record fields only show for "Create a new record"; choosing from the list picks "Another record"
        document.querySelectorAll('[data-link-form]').forEach(form => {
            form.addEventListener('change', e => {
                if (e.target.name === 'other_record') form.querySelector('input[name=record][value=other]').checked = true;
                const chosen = form.querySelector('input[name=record]:checked');
                form.querySelector('[data-new-record]').hidden = !chosen || chosen.value !== 'new';
            });
        });
    </script>
</x-app-layout>
