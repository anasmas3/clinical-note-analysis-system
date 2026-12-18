{{-- Sign-up page. Step 1 adds username, role choice and the FR-01 password rule. --}}
<x-guest-layout title="Sign Up" heading="Create a CNAS Account" subheading="Doctors, nurses and admins need admin approval after verifying their email.">
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="form-group">
            <x-input-label for="name" value="Full name" :required="true" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="form-group">
            <x-input-label for="email" value="Email" :required="true" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="form-group">
            <x-input-label for="password" value="Password" :required="true" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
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
</x-guest-layout>
