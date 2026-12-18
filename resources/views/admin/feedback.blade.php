{{-- Feedback review (SDD screen 18, FR-35): low-rated analyses and the terms CNAS missed most, with "Add to dictionary". --}}
@php
    use App\Models\MedicalTerm;
    use App\Services\DictionaryService;
    use App\Support\NoteHighlighter;

    $categoryLabels = ['symptom' => 'Symptom', 'diagnosis' => 'Diagnosis', 'medication' => 'Medication', 'procedure' => 'Procedure', 'body_part' => 'Body part'];
@endphp
<x-app-layout title="Feedback Review">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Feedback review</h1>
            <p>What doctors and nurses think of the analysis, and the words CNAS missed. Adding a missed word to the dictionary means the next note analysed finds it.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="dash-grid mb-md">
        <div class="stat-card span-4">
            <div class="stat-card-label">Ratings</div>
            <div class="stat-card-value">{{ $total }}</div>
            <p class="stat-card-note">One per person per note. People can change theirs.</p>
        </div>
        <div class="stat-card span-4">
            <div class="stat-card-label">Average accuracy</div>
            <div class="stat-card-value">{{ $avgAccuracy === null ? '–' : number_format($avgAccuracy, 1) }}<span class="stat-card-unit"> / 5</span></div>
            <p class="stat-card-note">Usefulness {{ $avgUsefulness === null ? '–' : number_format($avgUsefulness, 1) }} out of 5.</p>
        </div>
        <div class="stat-card span-4">
            <div class="stat-card-label">Low ratings</div>
            <div class="stat-card-value">{{ $lowRated->count() }} @if ($lowRated->isNotEmpty())<span class="badge badge-warning">to read</span>@endif</div>
            <p class="stat-card-note">2 stars or fewer for accuracy or usefulness.</p>
        </div>
    </div>

    <div class="dash-grid">
        <section class="card span-7" aria-labelledby="missed-title">
            <div class="card-header">
                <div>
                    <h3 id="missed-title">Words CNAS missed</h3>
                    <p>Findings that doctors added by hand on the review page, most frequent first.</p>
                </div>
            </div>
            <div class="card-body">
                @forelse ($missed as $i => $row)
                    @php $suggested = DictionaryService::TERM_CATEGORY[$row->category] ?? 'symptom'; @endphp
                    <article class="missed-term">
                        <div class="missed-term-head">
                            <div>
                                <strong>{{ $row->text }}</strong>
                                <span class="type-chip {{ NoteHighlighter::CLASSES[$row->category] }}">{{ NoteHighlighter::LABELS[$row->category] }}</span>
                            </div>
                            <span class="text-secondary text-small">Added {{ $row->times }} {{ Str::plural('time', $row->times) }} in {{ $row->notes }} {{ Str::plural('note', $row->notes) }}</span>
                        </div>
                        <details>
                            <summary class="btn btn-secondary btn-sm">Add to dictionary</summary>
                            <form method="POST" action="{{ route('admin.feedback.dictionary') }}" class="dictionary-form" data-dictionary-form>
                                @csrf
                                <input type="hidden" name="text" value="{{ $row->text }}">
                                <fieldset class="flex gap-sm flex-wrap">
                                    <legend class="sr-only">Add "{{ $row->text }}" as</legend>
                                    <label class="form-check"><input type="radio" name="as" value="term" checked> A new term</label>
                                    <label class="form-check"><input type="radio" name="as" value="synonym"> Another name for a term CNAS knows</label>
                                </fieldset>
                                <div data-as="term" class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label" for="category-{{ $i }}">Category</label>
                                        <select id="category-{{ $i }}" name="category" class="form-select">
                                            @foreach (MedicalTerm::CATEGORIES as $category)
                                                <option value="{{ $category }}" @selected($suggested === $category)>{{ $categoryLabels[$category] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="icd-{{ $i }}">ICD-10 code (optional)</label>
                                        <input id="icd-{{ $i }}" name="icd10_code" class="form-input" maxlength="10" placeholder="For example J45.9">
                                    </div>
                                    <label class="form-check"><input type="checkbox" name="is_critical" value="1"> Critical: raise an alert when found</label>
                                </div>
                                <div data-as="synonym" class="form-group" hidden>
                                    <label class="form-label" for="of-{{ $i }}">Another name for</label>
                                    <input id="of-{{ $i }}" name="of_term" class="form-input" list="term-names" placeholder="Start typing, for example acetaminophen">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Add "{{ $row->text }}"</button>
                            </form>
                        </details>
                    </article>
                @empty
                    <div class="empty-state">
                        <p>No missed words yet. When a doctor uses "Add a finding CNAS missed" on a note, the words appear here.</p>
                    </div>
                @endforelse
                <datalist id="term-names">
                    @foreach ($termNames as $name)<option value="{{ $name }}">@endforeach
                </datalist>
            </div>
        </section>

        <div class="dash-stack span-5">
            <section class="card" aria-labelledby="low-title">
                <div class="card-header"><h3 id="low-title">Low ratings</h3></div>
                <div class="card-body" style="padding-top: 4px;">
                    @forelse ($lowRated as $feedback)
                        <div class="feedback-item">
                            <div class="list-row-title">
                                Note #{{ $feedback->note_id }} for {{ $feedback->note->patient->fullName() }}
                            </div>
                            <div class="list-row-sub">
                                Accuracy {{ $feedback->accuracy_rating }}, usefulness {{ $feedback->usefulness_rating }} out of 5.
                                By {{ $feedback->user->full_name }}, {{ $feedback->created_at->format('j M Y') }}.
                            </div>
                            @if ($feedback->comment)<p class="feedback-comment">{{ $feedback->comment }}</p>@endif
                        </div>
                    @empty
                        <p class="text-secondary text-small">No analysis has 2 stars or fewer.</p>
                    @endforelse
                </div>
            </section>

            <section class="card" aria-labelledby="recent-title">
                <div class="card-header"><h3 id="recent-title">Latest ratings</h3></div>
                <div class="card-body" style="padding-top: 4px;">
                    @forelse ($recent as $feedback)
                        <div class="list-row">
                            <div class="list-row-main">
                                <div class="list-row-title">{{ $feedback->user->full_name }} on note #{{ $feedback->note_id }}</div>
                                <div class="list-row-sub">{{ $feedback->note->patient->fullName() }}, {{ $feedback->created_at->format('j M Y') }}</div>
                            </div>
                            <span class="badge badge-neutral">{{ $feedback->accuracy_rating }} and {{ $feedback->usefulness_rating }} stars</span>
                        </div>
                    @empty
                        <p class="text-secondary text-small">No ratings yet. Doctors and nurses rate an analysis at the bottom of its review page.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <script>
        // Show the fields for "new term" or "another name" to match the chosen option.
        document.querySelectorAll('[data-dictionary-form]').forEach(function (form) {
            var update = function () {
                var as = form.querySelector('input[name="as"]:checked').value;
                form.querySelectorAll('[data-as]').forEach(function (part) { part.hidden = part.dataset.as !== as; });
            };
            form.querySelectorAll('input[name="as"]').forEach(function (radio) { radio.addEventListener('change', update); });
            update();
        });
    </script>
</x-app-layout>
