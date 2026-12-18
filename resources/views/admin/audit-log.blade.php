{{-- Audit log (SDD screen 21, FR-12): filter by user, action and date. --}}
<x-app-layout title="Audit Log">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Audit Log</h1>
            <p>Who did what, to which record, from which IP address, and when. Entries are never changed or deleted.</p>
        </div>
    </div>

    <div class="card mb-lg">
        <div class="card-body" style="padding: var(--space-md);">
            <form method="GET" action="{{ route('admin.audit-log') }}" class="search-bar">
                <div class="filter-group">
                    <select name="user_id" class="form-select" aria-label="Filter by user">
                        <option value="">All users</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $u->id)>{{ $u->full_name }}</option>
                        @endforeach
                    </select>
                    <select name="action" class="form-select" aria-label="Filter by action">
                        <option value="">All actions</option>
                        @foreach ($actions as $action)
                            <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                        @endforeach
                    </select>
                    <label class="text-small" for="from">From</label>
                    <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-input" style="width: auto;">
                    <label class="text-small" for="to">To</label>
                    <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-input" style="width: auto;">
                    <button type="submit" class="btn btn-secondary">Filter</button>
                    @if (array_filter($filters))
                        <a href="{{ route('admin.audit-log') }}" class="btn btn-link">Clear</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Events</h3>
            <span class="text-small text-secondary">{{ $logs->total() }} {{ Str::plural('event', $logs->total()) }}</span>
        </div>
        <div class="table-container" style="border: none;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Record</th>
                        <th>IP address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="text-xs text-secondary">{{ $log->id }}</td>
                            <td>{{ $log->created_at->format('d M Y, H:i:s') }}</td>
                            <td>
                                @if ($log->user)
                                    {{ $log->user->full_name }}
                                    <div class="text-xs text-secondary">{{ $log->user->role->label() }}</div>
                                @else
                                    <span class="text-secondary">Unknown</span>
                                @endif
                            </td>
                            <td><code>{{ $log->action }}</code></td>
                            <td>{{ $log->table_name ? $log->table_name.' #'.$log->record_id : '—' }}</td>
                            <td>{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary">No events match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $logs->links('partials.pagination') }}
</x-app-layout>
