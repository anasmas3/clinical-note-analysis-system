{{-- Edit a note (FR-18): saving analyses it again, and a reviewed note needs a new review. --}}
<x-app-layout title="Edit Note">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Edit note</h1>
            <p>{{ $note->patient->fullName() }}, MRN {{ $note->patient->mrn }}. Saving analyses the note again{{ $note->status === 'reviewed' ? ', and it will need a new review' : '' }}.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="card" style="max-width: 900px;">
        <div class="card-body">
            <form method="POST" action="{{ route('notes.update', $note) }}">
                @csrf @method('PATCH')
                <div class="form-group" style="max-width: 320px;">
                    <label for="note_type" class="form-label">Note type</label>
                    <select id="note_type" name="note_type" class="form-select" required>
                        @foreach (\App\Models\ClinicalNote::TYPES as $type)
                            <option value="{{ $type }}" @selected(old('note_type', $note->note_type) === $type)>{{ ucfirst($type) }} note</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="raw_text" class="form-label">Note text</label>
                    <textarea id="raw_text" name="raw_text" class="form-textarea note-editor" rows="20" maxlength="100000" required>{{ old('raw_text', $note->raw_text) }}</textarea>
                </div>
                <div class="flex gap-sm">
                    <button type="submit" class="btn btn-primary">Save and analyse again</button>
                    <a href="{{ route('notes.review', $note) }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
