{{-- Breeze's "delete my account". Kept for now; step 1 decides whether CNAS keeps it,
     since admins normally suspend accounts instead (FR-08). --}}
<section>
    <h2>Delete account</h2>
    <p class="text-small text-secondary" style="margin-bottom: var(--space-md);">
        Deleting your account removes it permanently. This cannot be undone.
    </p>

    <details @if ($errors->userDeletion->isNotEmpty()) open @endif>
        <summary class="btn btn-danger" style="display: inline-flex; list-style: none;">Delete account</summary>

        <form method="post" action="{{ route('profile.destroy') }}" style="margin-top: var(--space-md);">
            @csrf
            @method('delete')

            <div class="form-group">
                <x-input-label for="delete_password" value="Enter your password to confirm" />
                <x-text-input id="delete_password" name="password" type="password" autocomplete="current-password" />
                <x-input-error :messages="$errors->userDeletion->get('password')" />
            </div>

            <x-danger-button>Permanently delete my account</x-danger-button>
        </form>
    </details>
</section>
