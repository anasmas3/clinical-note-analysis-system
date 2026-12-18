<section>
    <h2>Change password</h2>
    <p class="text-small text-secondary" style="margin-bottom: var(--space-md);">Use a long password that you don't use anywhere else.</p>

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')

        <div class="form-group">
            <x-input-label for="update_password_current_password" value="Current password" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div class="form-group">
            <x-input-label for="update_password_password" value="New password" />
            <x-text-input id="update_password_password" name="password" type="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" />
        </div>

        <div class="form-group">
            <x-input-label for="update_password_password_confirmation" value="Confirm new password" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>

        <div style="display: flex; align-items: center; gap: var(--space-md);">
            <x-primary-button>Save</x-primary-button>
            @if (session('status') === 'password-updated')
                <span class="text-small text-secondary" role="status">Saved.</span>
            @endif
        </div>
    </form>
</section>
