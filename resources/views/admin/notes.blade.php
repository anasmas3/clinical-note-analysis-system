{{-- Note submissions (SDD screen 15, FR-09): every note with author, patient, date and status; failed analyses can be run again. --}}
@php
    $statuses = ['draft' => 'Draft', 'analyzed' => 'Analysed', 'reviewed' => 'Reviewed', 'failed' => 'Failed'];
@endphp
<x-app-layout title="Note Submissions">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Note submissions</h1>
            <p>Every note written or uploaded in CNAS. A note whose analysis failed is kept, and you can run the analysis again.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="dash-grid mb-md">
        @foreach ($statuses as $status => $label)
            <a href="{{ route('admin.notes.index', ['status' => $status]) }}" class="stat-card span-3 stat-card-link {{ ($filters['status'] ?? null) === $status ? 'is-selected' : '' }}">
                <div class="stat-card-label">{{ $label }}</div>
                <div class="stat-card-value">{{ $counts[$status] ?? 0 }}</div>
                <p class="stat-card-note">{{ ['draft' => 'Saved, not analysed yet.', 'analyzed' => 'Waiting for a doctor to review.', 'reviewed' => 'Findings checked by a doctor.', 'failed' => 'The analysis stopped with an error.'][$status] }}</p>
            </a>
        @endforeach
    </div>

    <div class="filter-panel">
        <form method="GET" action="{{ route('admin.notes.index') }}" class="search-bar">
            <div class="filter-group">
                <select name="status" class="form-select" aria-label="Filter by status">
                    <option value="">Any status</option>
                    @foreach ($statuses as $status => $label)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="author" class="form-select" aria-label="Filter by author">
                    <option value="">Any author</option>
                    @foreach ($authors as $author)
                        <option value="{{ $author->id }}" @selected((string) ($filters['author'] ?? '') === (string) $author->id)>{{ $author->full_name }}</option>
                    @endforeach
                </select>
                <label class="text-small" for="from">From</label>
                <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-input" style="width: auto;">
                <label class="text-small" for="to">To</label>
                <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-input" style="width: auto;">
                <button type="submit" class="btn btn-secondary">Filter</button>
                @if (array_filter($filters))
                    <a href="{{ route('admin.notes.index') }}" class="btn btn-link">Clear</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Notes</h3>
            <span class="badge badge-neutral">{{ $notes->total() }} {{ Str::plural('note', $notes->total()) }}</span>
        </div>
        <div class="table-container" style="border: none;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Note</th>
                        <th>Patient</th>
                        <th>Author</th>
                        <th>Written</th>
                        <th>Status</th>
                        <th>Analysis</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notes as $note)
                        <tr>
                            <td>
                                <span class="person-name">#{{ $note->id }}, {{ $note->note_type }}</span>
                                <span class="person-sub" style="display: block;">{{ $note->files_count ? 'Uploaded file' : 'Typed' }}</span>
                            </td>
                            <td>
                                {{ $note->patient->fullName() }}
                                <span class="person-sub" style="display: block;">MRN {{ $note->patient->mrn }}</span>
                            </td>
                            <td>
                                {{ $note->author->full_name }}
                                <span class="person-sub" style="display: block;">{{ $note->author->role->label() }}</span>
                            </td>
                            <td>{{ $note->created_at->format('j M Y, H:i') }}</td>
                            <td>@include('partials.note-status', ['status' => $note->status])</td>
                            <td>
                                @if ($note->status === 'failed')
                                    <form method="POST" action="{{ route('admin.notes.retry', $note) }}">@csrf <button type="submit" class="btn btn-secondary btn-sm">Retry analysis</button></form>
                                @elseif ($note->status === 'draft')
                                    <span class="text-secondary">Not analysed yet</span>
                                @else
                                    {{ $note->entities_count }} {{ Str::plural('finding', $note->entities_count) }}, {{ $note->analysis_ms ?? '–' }} ms
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><p>No notes match these filters.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-md">{{ $notes->links('partials.pagination') }}</div>
</x-app-layout>
