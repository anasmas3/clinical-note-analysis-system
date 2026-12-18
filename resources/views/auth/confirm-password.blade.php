<x-guest-layout title="Confirm Password" heading="Confirm your password" subheading="Enter your password again to continue.">
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="form-group">
            <x-input-label for="password" value="Password" :required="true" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <x-primary-button class="btn-block">Confirm</x-primary-button>
    </form>
</x-guest-layout>
