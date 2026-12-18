{{-- Admin dashboard: account figures and the latest audit-log events. --}}
<x-app-layout title="System Administration">
    <div class="page-header">
        <div class="page-header-left">
            <h1>System Administration</h1>
            <p>Welcome, {{ Auth::user()->full_name }}.</p>
        </div>
        <div class="page-header-actions">
            <a href="{{ route('admin.users.index') }}" class="btn btn-primary">User management</a>
            <a href="{{ route('admin.audit-log') }}" class="btn btn-secondary">Audit log</a>
        </div>
    </div>

    @if ($pendingApprovals > 0)
        <div class="alert alert-warning" role="status">
            <div class="alert-content">
                <strong>{{ $pendingApprovals }} {{ Str::plural('sign-up', $pendingApprovals) }} waiting for approval.</strong>
                <a href="{{ route('admin.users.index', ['status' => 'pending_approval']) }}">Review {{ $pendingApprovals === 1 ? 'it' : 'them' }}</a>
            </div>
        </div>
    @endif

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-xl);">
        @foreach ($activeByRole as $role)
            <div class="stat-card">
                <div class="stat-card-info">
                    <div class="stat-card-label">Active {{ Str::plural($role->label()) }}</div>
                    <div class="stat-card-value">{{ $role->users_count }}</div>
                </div>
            </div>
        @endforeach
        <div class="stat-card">
            <div class="stat-card-info">
                <div class="stat-card-label">Suspended accounts</div>
                <div class="stat-card-value">{{ $suspended }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Latest activity</h3>
            <a href="{{ route('admin.audit-log') }}" class="text-small">Full audit log</a>
        </div>
        <div class="table-container" style="border: none;">
            <table class="data-table">
                <thead>
                    <tr><th>Time</th><th>User</th><th>Action</th><th>IP address</th></tr>
                </thead>
                <tbody>
                    @forelse ($recentEvents as $event)
                        <tr>
                            <td>{{ $event->created_at->format('d M Y, H:i') }}</td>
                            <td>{{ $event->user?->full_name ?? 'Unknown' }}</td>
                            <td><code>{{ $event->action }}</code></td>
                            <td>{{ $event->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary">No activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
