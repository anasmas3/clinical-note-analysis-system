<section>
    <h2>Profile information</h2>
    <p class="text-small text-secondary" style="margin-bottom: var(--space-md);">Update your name and email address.</p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('patch')

        <div class="form-group">
            <x-input-label for="full_name" value="Full name" :required="true" />
            <x-text-input id="full_name" name="full_name" type="text" :value="old('full_name', $user->full_name)" required autocomplete="name" />
            <x-input-error :messages="$errors->get('full_name')" />
        </div>

        <div class="form-group">
            <x-input-label for="email" value="Email" :required="true" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="form-hint">
                    Your email address is not verified.
                    <button form="send-verification" class="btn btn-link btn-sm">Send the verification email again.</button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <x-auth-session-status status="A new verification link has been sent to your email address." />
                @endif
            @endif
        </div>

        <div style="display: flex; align-items: center; gap: var(--space-md);">
            <x-primary-button>Save</x-primary-button>
            @if (session('status') === 'profile-updated')
                <span class="text-small text-secondary" role="status">Saved.</span>
            @endif
        </div>
    </form>
</section>
