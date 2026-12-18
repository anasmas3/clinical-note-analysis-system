{{-- Admin dashboard: account figures, sign-ups waiting for approval and the latest audit-log events. --}}
@php
    $totalActive = max(1, $activeByRole->sum('users_count'));
@endphp
<x-app-layout title="System Administration">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Hello, {{ Auth::user()->firstName() }}</h1>
            <p>{{ now()->format('l, j F') }}. Here is how CNAS accounts look today.</p>
        </div>
    </div>

    <div class="dash-grid">
        @foreach ($activeByRole as $role)
            <div class="stat-card span-3">
                <div class="stat-card-label">{{ Str::plural($role->label()) }}</div>
                <div class="stat-card-value">{{ $role->users_count }} <span class="badge badge-neutral">active</span></div>
                <div class="meter" role="img" aria-label="{{ round($role->users_count / $totalActive * 100) }}% of active accounts"><span style="width: {{ $role->users_count / $totalActive * 100 }}%"></span></div>
                <p class="stat-card-note">{{ round($role->users_count / $totalActive * 100) }}% of all active accounts</p>
            </div>
        @endforeach

        <div class="feature-card span-4">
            @if ($pendingApprovals > 0)
                <h2>Sign-ups to approve</h2>
                <div class="feature-card-big">{{ $pendingApprovals }}</div>
                <p>Staff who verified their email and are waiting for you before they can log in.</p>
                <div class="feature-card-action">
                    <a href="{{ route('admin.users.index', ['status' => 'pending_approval']) }}" class="btn btn-glass">Review {{ Str::plural('sign-up', $pendingApprovals) }}</a>
                </div>
            @else
                <h2>No sign-ups waiting</h2>
                <p>New staff accounts appear here after they verify their email.</p>
                <div class="feature-card-action">
                    <a href="{{ route('admin.users.index') }}" class="btn btn-glass">Open user management</a>
                </div>
            @endif
        </div>

        <div class="card span-8">
            <div class="card-header">
                <div>
                    <h3>Latest activity</h3>
                    <p>{{ $suspended }} {{ Str::plural('account', $suspended) }} suspended. Every action is kept in the audit log.</p>
                </div>
                <a href="{{ route('admin.audit-log') }}" class="btn btn-secondary btn-sm">Full audit log</a>
            </div>
            <div class="card-body" style="padding-top: 6px;">
                @forelse ($recentEvents as $event)
                    <div class="list-row">
                        <span class="avatar avatar-sm" aria-hidden="true">{{ $event->user?->initials() ?? '?' }}</span>
                        <div class="list-row-main">
                            <div class="list-row-title">{{ $event->user?->full_name ?? 'Unknown email' }}</div>
                            <div class="list-row-sub">{{ $event->created_at->format('j M, H:i') }} from {{ $event->ip_address }}</div>
                        </div>
                        <span class="badge {{ str_contains($event->action, 'fail') || $event->action === 'lockout' ? 'badge-error' : 'badge-primary' }}">{{ Str::headline($event->action) }}</span>
                    </div>
                @empty
                    <div class="empty-state"><p>No activity yet. Logins and account changes will show here.</p></div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
