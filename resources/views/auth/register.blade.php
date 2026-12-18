{{-- Sign-up (FR-01 for Doctor, Nurse and Admin; FR-46 for patients). --}}
@php use App\Models\Role; @endphp
<x-guest-layout title="Sign Up" heading="Create a CNAS Account" subheading="We'll email you a link to verify your address. It is valid for 24 hours.">
    <form method="POST" action="{{ route('register') }}" id="registerForm">
        @csrf

        <div class="form-group">
            <x-input-label for="role" value="I am signing up as" :required="true" />
            <select id="role" name="role" class="form-select" required>
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected(old('role', Role::DOCTOR) === $role)>{{ Role::LABELS[$role] }}</option>
                @endforeach
            </select>
            <div class="form-hint" id="roleHint">Doctor, Nurse and Admin accounts can log in after an administrator approves them.</div>
            <x-input-error :messages="$errors->get('role')" />
        </div>

        <div class="form-group">
            <x-input-label for="full_name" value="Full name" :required="true" />
            <x-text-input id="full_name" type="text" name="full_name" :value="old('full_name')" required autofocus autocomplete="name" maxlength="100" />
            <x-input-error :messages="$errors->get('full_name')" />
        </div>

        <div class="form-group">
            <x-input-label for="email" value="Email" :required="true" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" maxlength="150" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        {{-- Patients only (FR-46) --}}
        <div data-role-fields="patient" @if (old('role') !== Role::PATIENT) hidden @endif>
            <div class="form-group">
                <x-input-label for="phone" value="Phone" :required="true" />
                <x-text-input id="phone" type="tel" name="phone" :value="old('phone')" autocomplete="tel" maxlength="20" placeholder="e.g. 01012345678" />
                <x-input-error :messages="$errors->get('phone')" />
            </div>
            <div class="form-group">
                <x-input-label for="national_id" value="National ID" :required="true" />
                <x-text-input id="national_id" type="text" name="national_id" :value="old('national_id')" inputmode="numeric" maxlength="14" placeholder="14 digits" />
                <div class="form-hint">As shown on your national ID card. The clinic checks the card before linking your records.</div>
                <x-input-error :messages="$errors->get('national_id')" />
            </div>
            <div class="form-group">
                <x-input-label for="date_of_birth" value="Date of birth" :required="true" />
                <x-text-input id="date_of_birth" type="date" name="date_of_birth" :value="old('date_of_birth')" max="{{ now()->subDay()->toDateString() }}" />
                <x-input-error :messages="$errors->get('date_of_birth')" />
            </div>
        </div>

        <div class="form-group">
            <x-input-label for="password" value="Password" :required="true" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" minlength="8" />
            <div class="form-hint">At least 8 characters, with letters and digits.</div>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="form-group">
            <x-input-label for="password_confirmation" value="Confirm password" :required="true" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button class="btn-block btn-lg" style="margin-top: var(--space-md);">Create account</x-primary-button>
    </form>

    <div style="text-align: center; margin-top: var(--space-xl); padding-top: var(--space-md); border-top: 1px solid var(--color-border); font-size: var(--font-size-sm);">
        Already have an account? <a href="{{ route('login') }}"><strong>Log in</strong></a>
    </div>

    <script>
        // Show the patient fields only when "Patient" is chosen.
        (function () {
            var role = document.getElementById('role');
            var patientFields = document.querySelector('[data-role-fields="patient"]');
            var hint = document.getElementById('roleHint');
            function update() {
                var isPatient = role.value === 'patient';
                patientFields.hidden = !isPatient;
                patientFields.querySelectorAll('input').forEach(function (input) { input.required = isPatient; });
                hint.textContent = isPatient
                    ? 'Patient accounts can log in as soon as the email is verified.'
                    : 'Doctor, Nurse and Admin accounts can log in after an administrator approves them.';
            }
            role.addEventListener('change', update);
            update();
        })();
    </script>
</x-guest-layout>
