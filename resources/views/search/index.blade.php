{{-- Search (SDD screen 10, FR-36): notes by patient, date, keyword, finding and category. --}}
@php
    use App\Models\ExtractedEntity;
    use App\Support\NoteHighlighter;
@endphp
<x-app-layout title="Search">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Search notes</h1>
            <p>Use any of the fields. A finding search only matches findings that are about the patient, not negated ones.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="card mb-md">
        <div class="card-body">
            <form method="GET" action="{{ route('search') }}">
                <div class="form-grid form-grid-3">
                    <div class="form-group">
                        <label for="q" class="form-label">Words in the note</label>
                        <input id="q" name="q" type="search" class="form-input" value="{{ $filters['q'] ?? '' }}" placeholder="For example appendicitis">
                    </div>
                    <div class="form-group">
                        <label for="patient" class="form-label">Patient name or MRN</label>
                        <input id="patient" name="patient" class="form-input" value="{{ $filters['patient'] ?? '' }}">
                    </div>
                    <div class="form-group">
                        <label for="finding" class="form-label">Finding</label>
                        <input id="finding" name="finding" class="form-input" value="{{ $filters['finding'] ?? '' }}" placeholder="For example hypertension">
                    </div>
                    <div class="form-group">
                        <label for="category" class="form-label">Finding category</label>
                        <select id="category" name="category" class="form-select">
                            <option value="">Any category</option>
                            @foreach (ExtractedEntity::CATEGORIES as $category)
                                <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ NoteHighlighter::LABELS[$category] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="from" class="form-label">Written from</label>
                        <input id="from" name="from" type="date" class="form-input" value="{{ $filters['from'] ?? '' }}">
                    </div>
                    <div class="form-group">
                        <label for="to" class="form-label">Written until</label>
                        <input id="to" name="to" type="date" class="form-input" value="{{ $filters['to'] ?? '' }}">
                    </div>
                </div>
                <div class="flex gap-sm">
                    <button type="submit" class="btn btn-primary">Search</button>
                    @if ($filters !== [])
                        <a href="{{ route('search') }}" class="btn btn-link">Clear</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if ($notes !== null)
        <div class="card">
            <div class="card-header">
                <h3>Results</h3>
                <span class="badge badge-neutral">{{ $notes->total() }} {{ Str::plural('note', $notes->total()) }}</span>
            </div>
            <div class="card-body" style="padding-top: 4px;">
                @forelse ($notes as $note)
                    <a href="{{ route('notes.review', $note) }}" class="list-row list-row-link">
                        <span class="list-row-icon"><x-icon name="notes" /></span>
                        <div class="list-row-main">
                            <div class="list-row-title">{{ $note->patient->fullName() }}, MRN {{ $note->patient->mrn }}</div>
                            <div class="list-row-sub">
                                {{ ucfirst($note->note_type) }} note by {{ $note->author->full_name }}, {{ $note->created_at->format('j M Y') }}.
                                {{ Str::limit(Str::before((string) $note->summary, "\n"), 100) }}
                            </div>
                        </div>
                        @include('partials.note-status', ['status' => $note->status])
                    </a>
                @empty
                    <div class="empty-state"><p>No notes match. Try fewer fields, or a shorter word.</p></div>
                @endforelse
            </div>
        </div>
        <div class="mt-md">{{ $notes->links('partials.pagination') }}</div>
    @endif
</x-app-layout>
