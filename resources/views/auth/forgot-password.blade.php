<x-guest-layout title="Forgot Password" heading="Reset your password" subheading="Enter your email and we will send you a reset link. The link is valid for 1 hour.">
    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="form-group">
            <x-input-label for="email" value="Email" :required="true" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-primary-button class="btn-block btn-lg">Send reset link</x-primary-button>
    </form>

    <div class="text-center text-small" style="margin-top: var(--space-lg);">
        <a href="{{ route('login') }}">Back to login</a>
    </div>
</x-guest-layout>
