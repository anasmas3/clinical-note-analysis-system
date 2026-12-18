{{-- Start a discussion (FR-42, FR-43). "Discuss in forum" on the review page arrives here with the analysis attached. --}}
<x-app-layout title="Start a Discussion">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Start a discussion</h1>
            <p>Other doctors and nurses can reply. Write about the case, not the person: don't name the patient.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <section class="card forum-form-card" aria-labelledby="new-title">
        <div class="card-header"><h3 id="new-title">Your discussion</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('forum.store') }}">
                @csrf
                <div class="form-group">
                    <label for="title" class="form-label">Title</label>
                    <input type="text" id="title" name="title" value="{{ old('title') }}" maxlength="150" required class="form-input"
                           placeholder="For example, how should we read a borderline HbA1c?">
                </div>
                <div class="form-group">
                    <label for="body" class="form-label">Message</label>
                    <textarea id="body" name="body" rows="7" required class="form-textarea">{{ old('body') }}</textarea>
                </div>

                @if ($note)
                    <input type="hidden" name="attached_note_id" value="{{ $note->id }}">
                    @include('forum.partials.analysis', ['note' => $note])
                    <p class="form-hint">This is exactly what others will see of the note.</p>
                @else
                    <div class="form-group">
                        <label for="attached_note_id" class="form-label">Attach an analysis (optional)</label>
                        <select id="attached_note_id" name="attached_note_id" class="form-select">
                            <option value="">No analysis</option>
                            @foreach ($myNotes as $mine)
                                <option value="{{ $mine->id }}" @selected((int) old('attached_note_id') === $mine->id)>Note #{{ $mine->id }}, {{ $mine->note_type }} note of {{ $mine->created_at->format('j M Y') }}</option>
                            @endforeach
                        </select>
                        <p class="form-hint">Your own analysed notes. Others see the findings only, without the patient's name, MRN, national ID or date of birth.</p>
                    </div>
                @endif

                <div class="flex gap-sm mt-md">
                    <button type="submit" class="btn btn-primary">Post discussion</button>
                    <a href="{{ $note ? route('notes.review', $note) : route('forum.index') }}" class="btn btn-link">Cancel</a>
                </div>
            </form>
        </div>
    </section>
</x-app-layout>
