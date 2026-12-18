<x-app-layout title="My Profile">
    <div class="page-header">
        <div class="page-header-left">
            <h1>My Profile</h1>
            <p>Your name, email and password.</p>
        </div>
    </div>

    <div style="display: grid; gap: var(--space-lg); max-width: 720px;">
        <div class="card"><div class="card-body">
            @include('profile.partials.update-profile-information-form')
        </div></div>

        <div class="card"><div class="card-body">
            @include('profile.partials.update-password-form')
        </div></div>

        <div class="card"><div class="card-body">
            @include('profile.partials.delete-user-form')
        </div></div>
    </div>
</x-app-layout>
