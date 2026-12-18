{{-- FR-07: shown when the user's role may not open a page. --}}
<x-guest-layout title="Access denied" heading="Access denied">
    <div class="alert alert-error" role="alert">
        <div class="alert-content">{{ $exception->getMessage() ?: 'You do not have permission to open this page.' }}</div>
    </div>
    <p class="text-small text-secondary">If you think you should have access, ask the administrator.</p>
    <div style="margin-top: var(--space-lg);">
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-block">Back to my dashboard</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary btn-block">Log in</a>
        @endauth
    </div>
</x-guest-layout>
