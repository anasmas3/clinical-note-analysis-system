{{-- User management (SDD screen 14): approve or reject sign-ups, change roles, suspend and reactivate (FR-03, FR-08). --}}
@php
    use App\Models\Role;
    use App\Models\User;

    $statusBadge = [
        User::STATUS_ACTIVE => 'badge-success',
        User::STATUS_PENDING_APPROVAL => 'badge-warning',
        User::STATUS_PENDING_EMAIL => 'badge-neutral',
        User::STATUS_SUSPENDED => 'badge-error',
    ];
@endphp
<x-app-layout title="User Management">
    <div class="page-header">
        <div class="page-header-left">
            <h1>User Management</h1>
            <p>Approve verified sign-ups, change roles, and suspend or reactivate accounts.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert"><div class="alert-content">{{ $errors->first() }}</div></div>
    @endif

    @if ($pendingCount > 0 && ($filters['status'] ?? null) !== User::STATUS_PENDING_APPROVAL)
        <div class="alert alert-warning" role="status">
            <div class="alert-content">
                <strong>{{ $pendingCount }} {{ Str::plural('sign-up', $pendingCount) }} waiting for approval.</strong>
                <a href="{{ route('admin.users.index', ['status' => User::STATUS_PENDING_APPROVAL]) }}">Show only those</a>
            </div>
        </div>
    @endif

    <div class="filter-panel">
        <div>
            <form method="GET" action="{{ route('admin.users.index') }}" class="search-bar">
                <div class="search-input-wrapper">
                    <span class="search-icon"><x-icon name="search" /></span>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-input" placeholder="Search by name or email" aria-label="Search by name or email">
                </div>
                <div class="filter-group">
                    <select name="role" class="form-select" aria-label="Filter by role">
                        <option value="">All roles</option>
                        @foreach (Role::LABELS as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ Str::plural($label) }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="form-select" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        @foreach (User::STATUS_LABELS as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-secondary">Filter</button>
                    @if (array_filter($filters))
                        <a href="{{ route('admin.users.index') }}" class="btn btn-link">Clear</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Accounts</h3>
            <span class="badge badge-neutral">{{ $users->total() }} {{ Str::plural('account', $users->total()) }}</span>
        </div>
        <div class="table-container" style="border: none;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name and email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Signed up</th>
                        <th>Last login</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php $isMe = $user->is(Auth::user()); @endphp
                        <tr>
                            <td>
                                <div class="person">
                                    <span class="avatar avatar-sm" aria-hidden="true">{{ $user->initials() }}</span>
                                    <div>
                                        <div class="person-name">{{ $user->full_name }}@if ($isMe) <span class="person-sub">(you)</span>@endif</div>
                                        <div class="person-sub">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($isMe || $user->isPatient())
                                    {{ $user->role->label() }}
                                @else
                                    <form method="POST" action="{{ route('admin.users.role', $user) }}" class="inline-form">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="form-select form-select-sm" aria-label="Role of {{ $user->full_name }}">
                                            @foreach ([Role::DOCTOR, Role::NURSE, Role::ADMIN] as $role)
                                                <option value="{{ $role }}" @selected($user->roleName() === $role)>{{ Role::LABELS[$role] }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-ghost btn-sm">Save</button>
                                    </form>
                                @endif
                            </td>
                            <td><span class="badge {{ $statusBadge[$user->status] ?? 'badge-neutral' }}">{{ $user->statusLabel() }}</span></td>
                            <td>{{ $user->created_at?->format('d M Y') }}</td>
                            <td>{{ $user->last_login?->format('d M Y, H:i') ?? 'Never' }}</td>
                            <td>
                                <div class="table-actions">
                                    @if ($user->status === User::STATUS_PENDING_APPROVAL)
                                        <form method="POST" action="{{ route('admin.users.approve', $user) }}" class="inline-form">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.reject', $user) }}" class="inline-form"
                                              data-confirm="Reject the sign-up of {{ $user->full_name }}? The account will be removed." onsubmit="return confirm(this.dataset.confirm);">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                        </form>
                                    @elseif ($user->status === User::STATUS_ACTIVE && ! $isMe)
                                        <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="inline-form"
                                              data-confirm="Suspend {{ $user->full_name }}? They will be logged out and cannot log in until reactivated." onsubmit="return confirm(this.dataset.confirm);">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm">Suspend</button>
                                        </form>
                                    @elseif ($user->status === User::STATUS_SUSPENDED)
                                        <form method="POST" action="{{ route('admin.users.reactivate', $user) }}" class="inline-form">
                                            @csrf
                                            <button type="submit" class="btn btn-teal btn-sm">Reactivate</button>
                                        </form>
                                    @elseif ($user->status === User::STATUS_PENDING_EMAIL)
                                        <span class="text-xs text-secondary">Waiting for email verification</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary">No accounts match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $users->links('partials.pagination') }}
</x-app-layout>
