<x-guest-layout title="Verify Email" heading="Verify Your Email">
    <p class="text-small text-secondary" style="margin-bottom: var(--space-md);">
        We sent a verification link to your email address. Click it to continue.
        If you didn't get the email, we can send another.
    </p>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status status="A new verification link has been sent to the email address you gave when signing up." />
    @endif

    <div style="display: flex; justify-content: space-between; align-items: center; gap: var(--space-md); margin-top: var(--space-lg);">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>Resend verification email</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-link">Log out</button>
        </form>
    </div>
</x-guest-layout>
