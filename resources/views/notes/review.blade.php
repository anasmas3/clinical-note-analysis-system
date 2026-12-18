{{-- Note review (SDD screen 8 and 7.3, FR-30 to FR-34): the note with highlighted findings, the summary, the findings, the alerts, observations and ratings. --}}
@php
    use App\Models\ExtractedEntity;
    use App\Support\NoteHighlighter;

    $sectionLabels = ['history' => 'History', 'medications' => 'Medications', 'exam' => 'Examination', 'assessment' => 'Assessment', 'plan' => 'Plan', 'none' => 'No heading'];
    $openAlerts = $note->alerts->whereNull('acknowledged_at')->sortBy(fn ($a) => array_search($a->severity, ['high', 'medium', 'low']));
    $closedAlerts = $note->alerts->whereNotNull('acknowledged_at');
    $analysed = in_array($note->status, ['analyzed', 'reviewed'], true);
@endphp
<x-app-layout title="Note Review" :styles="['analysis']">
    <div class="page-header">
        <div class="page-header-left">
            <h1>{{ ucfirst($note->note_type) }} note for {{ $note->patient->fullName() }}</h1>
            <p>
                <a href="{{ route('patients.show', $note->patient) }}">MRN {{ $note->patient->mrn }}</a>.
                Written by {{ $note->author->full_name }} on {{ $note->created_at->format('j M Y \a\t H:i') }}.
                @include('partials.note-status', ['status' => $note->status])
            </p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="review-actions">
        @if ($canEdit)
            <a href="{{ route('notes.edit', $note) }}" class="btn btn-secondary">Edit note</a>
        @endif
        @if ($canEdit && ! $analysed)
            <form method="POST" action="{{ route('notes.retry', $note) }}">@csrf <button type="submit" class="btn btn-primary">Retry analysis</button></form>
        @endif
        @if ($canReview && $note->status === 'analyzed')
            <form method="POST" action="{{ route('notes.review.save', $note) }}">@csrf <button type="submit" class="btn btn-primary">Save review</button></form>
        @endif
        @if ($analysed)
            {{-- FR-43: opens a new discussion with this analysis attached, without patient identifiers --}}
            <a href="{{ route('forum.create', ['note' => $note->id]) }}" class="btn btn-secondary"><x-icon name="forum" /> Discuss in forum</a>
        @endif
        @foreach ($note->files as $file)
            <a href="{{ route('notes.files.download', [$note, $file]) }}" class="btn btn-ghost">
                <x-icon name="upload" /> {{ $file->original_name }}@if ($file->ocr_used) (OCR {{ number_format($file->ocr_confidence, 0) }}%)@endif
            </a>
        @endforeach
    </div>

    <div class="alert alert-info decision-notice" role="note">
        <div class="alert-content">
            <strong>CNAS supports, and does not replace, clinical judgement.</strong>
            The findings are suggestions from a rule-based engine. Check each one against the note before relying on it.
            @if ($note->status === 'analyzed' && $canReview) When you have checked them, choose "Save review". @endif
        </div>
    </div>

    @if (! $analysed)
        <div class="card">
            <div class="empty-state">
                @if ($note->status === 'failed')
                    <p><strong>The analysis of this note failed.</strong> The note is saved. Use "Retry analysis" to run it again{{ $canEdit ? '' : ', or ask its author to' }}.</p>
                @else
                    <p><strong>This note has not been analysed yet.</strong> {{ $canEdit ? 'Use "Retry analysis" to analyse it now.' : 'Its author can analyse it.' }}</p>
                @endif
            </div>
            <div class="card-body"><div class="note-text-display">{{ $note->raw_text }}</div></div>
        </div>
    @else
        @if ($openAlerts->isNotEmpty() || $closedAlerts->isNotEmpty())
            <section class="critical-alerts-box" aria-labelledby="alerts-title">
                <h2 id="alerts-title" class="critical-alerts-header">
                    {{ $openAlerts->count() }} open {{ Str::plural('alert', $openAlerts->count()) }}
                    @if ($closedAlerts->isNotEmpty())<span class="text-secondary text-small">, {{ $closedAlerts->count() }} acknowledged</span>@endif
                </h2>
                @foreach ($openAlerts as $alert)
                    <div class="critical-alert-item severity-{{ $alert->severity }}">
                        <span><strong>{{ $alert->message }}</strong> <span class="badge {{ ['high' => 'badge-error', 'medium' => 'badge-warning', 'low' => 'badge-info'][$alert->severity] }}">{{ ucfirst($alert->severity) }}</span></span>
                        @if ($canReview)
                            <form method="POST" action="{{ route('alerts.acknowledge', $alert) }}">@csrf <button type="submit" class="btn btn-secondary btn-sm">Acknowledge</button></form>
                        @endif
                    </div>
                @endforeach
                @foreach ($closedAlerts as $alert)
                    <div class="critical-alert-item is-acknowledged">
                        <span>{{ $alert->message }}</span>
                        <span class="text-secondary text-small">Acknowledged by {{ $alert->acknowledgedBy?->full_name ?? 'a former user' }}, {{ $alert->acknowledged_at->format('j M, H:i') }}</span>
                    </div>
                @endforeach
            </section>
        @endif

        <div class="workspace-container review-workspace">
            <section class="workspace-panel" aria-labelledby="note-title">
                <div class="workspace-panel-header">
                    <h3 id="note-title">Note</h3>
                    @if ($hasMl)
                        <div class="tabs" role="group" aria-label="Which findings to show">
                            @foreach (['rules' => 'Rules', 'ml' => 'ML', 'both' => 'Both'] as $value => $label)
                                <a href="{{ route('notes.review', [$note, 'view' => $value]) }}" class="tab {{ $view === $value ? 'active' : '' }}" @if ($view === $value) aria-current="true" @endif>{{ $label }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="workspace-panel-body">
                    <div class="hl-legend mb-md" aria-label="Colour key">
                        <span><i class="hl-diagnosis"></i> Diagnosis or history</span>
                        <span><i class="hl-medication"></i> Medication or plan</span>
                        <span><i class="hl-symptom"></i> Symptom</span>
                        <span><i class="hl-vital"></i> Vital sign</span>
                        <span><i class="hl-allergy"></i> Allergy</span>
                        <span><i class="hl-other"></i> Procedure or body part</span>
                        <span><i class="dashed"></i> Not about this patient (negated or a relative)</span>
                    </div>
                    <div class="note-text-display" data-note-text>{{ $highlighted }}</div>
                </div>
            </section>

            <div class="review-side">
                <section class="card" aria-labelledby="summary-title">
                    <div class="card-header">
                        <h3 id="summary-title">Summary</h3>
                        <span class="text-secondary text-small">Analysed in {{ $note->analysis_ms }} ms</span>
                    </div>
                    <div class="card-body summary-lines">
                        @foreach (explode("\n", (string) $note->summary) as $line)
                            @if (str_contains($line, ':'))
                                <p><strong>{{ Str::before($line, ':') }}:</strong>{{ Str::after($line, ':') }}</p>
                            @else
                                <p>{{ $line }}</p>
                            @endif
                        @endforeach
                    </div>
                </section>

                <section class="card" aria-labelledby="findings-title">
                    <div class="card-header">
                        <div>
                            <h3 id="findings-title">Findings</h3>
                            <p>{{ $findings->count() }} found, {{ $findings->whereNotNull('verified_by')->count() }} confirmed.</p>
                        </div>
                    </div>
                    <div class="card-body findings-list">
                        @forelse ($findings as $finding)
                            @php $context = $contexts[$finding->id] ?? null; @endphp
                            <article class="entity-row {{ $finding->verified_by ? 'status-accepted' : '' }}" id="finding-{{ $finding->id }}" data-finding="{{ $finding->id }}">
                                <div class="entity-top">
                                    <span class="type-chip {{ $context === 'allergy' ? 'hl-allergy' : NoteHighlighter::CLASSES[$finding->category] }}">{{ $context === 'allergy' ? 'Allergy' : NoteHighlighter::LABELS[$finding->category] }}</span>
                                    <a href="#hl-{{ $finding->id }}" class="entity-title {{ $finding->is_negated ? 'entity-negated' : '' }}">{{ $finding->entity_text }}</a>
                                </div>
                                <p class="entity-attributes">
                                    @if ($finding->term && strcasecmp($finding->term->term, $finding->entity_text) !== 0)
                                        {{ $finding->term->term }}.
                                    @endif
                                    @if ($finding->term?->icd10_code) ICD-10 {{ $finding->term->icd10_code }}. @endif
                                    @if ($finding->category !== 'vital' && ($finding->value || $finding->frequency))
                                        {{ trim($finding->value.' '.$finding->unit.' '.$finding->frequency) }}.
                                    @endif
                                    {{ $sectionLabels[$finding->section] }} section.
                                    @if ($finding->is_negated) <strong>{{ $context === 'family' ? 'About a relative.' : 'Negated.' }}</strong> @endif
                                    @if ($finding->source === 'ml') Found by the ML service ({{ round($finding->confidence * 100) }}%). @endif
                                    @if ($finding->verifier) Confirmed by {{ $finding->verifier->full_name }}. @endif
                                </p>

                                @if ($canReview)
                                    <div class="entity-actions-bar">
                                        @unless ($finding->verified_by)
                                            <form method="POST" action="{{ route('findings.confirm', $finding) }}">@csrf <button type="submit" class="btn btn-ghost btn-sm">Confirm</button></form>
                                        @endunless
                                        <details class="finding-edit">
                                            <summary class="btn btn-ghost btn-sm">Edit</summary>
                                            <form method="POST" action="{{ route('findings.update', $finding) }}" class="finding-form">
                                                @csrf @method('PATCH')
                                                <label class="form-label" for="category-{{ $finding->id }}">Category</label>
                                                <select id="category-{{ $finding->id }}" name="category" class="form-select form-select-sm">
                                                    @foreach (ExtractedEntity::CATEGORIES as $category)
                                                        <option value="{{ $category }}" @selected($finding->category === $category)>{{ NoteHighlighter::LABELS[$category] }}</option>
                                                    @endforeach
                                                </select>
                                                @if (in_array($finding->category, ['medication', 'treatment_plan'], true))
                                                    <div class="flex gap-xs">
                                                        <input name="value" class="form-input" value="{{ $finding->value }}" placeholder="Dose" aria-label="Dose" maxlength="50">
                                                        <input name="unit" class="form-input" value="{{ $finding->unit }}" placeholder="Unit" aria-label="Unit" maxlength="20">
                                                        <input name="frequency" class="form-input" value="{{ $finding->frequency }}" placeholder="How often" aria-label="How often" maxlength="30">
                                                    </div>
                                                @endif
                                                <label class="form-check"><input type="checkbox" name="is_negated" value="1" @checked($finding->is_negated)> Not about this patient (negated)</label>
                                                <button type="submit" class="btn btn-primary btn-sm">Save finding</button>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('findings.destroy', $finding) }}" onsubmit="return confirm('Remove this finding?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-sm">Remove</button>
                                        </form>
                                    </div>
                                @endif
                            </article>
                        @empty
                            <div class="empty-state"><p>No findings were recognised in this note.</p></div>
                        @endforelse
                    </div>

                    @if ($canReview)
                        <details class="card-body add-finding" @if ($errors->has('entity_text')) open @endif>
                            <summary class="btn btn-secondary btn-sm">Add a finding CNAS missed</summary>
                            <form method="POST" action="{{ route('findings.store', $note) }}" class="finding-form mt-sm">
                                @csrf
                                <label for="entity_text" class="form-label">Words exactly as written in the note</label>
                                <input id="entity_text" name="entity_text" class="form-input" maxlength="150" required value="{{ old('entity_text') }}">
                                <label for="new-category" class="form-label">Category</label>
                                <select id="new-category" name="category" class="form-select">
                                    @foreach (ExtractedEntity::CATEGORIES as $category)
                                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ NoteHighlighter::LABELS[$category] }}</option>
                                    @endforeach
                                </select>
                                <label class="form-check"><input type="checkbox" name="is_negated" value="1"> Not about this patient (negated)</label>
                                <button type="submit" class="btn btn-primary btn-sm">Add finding</button>
                            </form>
                        </details>
                    @endif
                </section>
            </div>
        </div>

        <div class="review-extras">
            <section class="card" id="observations" aria-labelledby="observations-title">
                <div class="card-header">
                    <div>
                        <h3 id="observations-title">Observations and recommendations</h3>
                        <p>Saved in {{ $note->patient->first_name }}'s record and shown on the patient timeline.</p>
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($note->observations->sortBy('created_at') as $observation)
                        <article class="observation">
                            <p>{{ $observation->observation }}</p>
                            @if ($observation->recommendation)
                                <p><strong>Recommendation:</strong> {{ $observation->recommendation }}</p>
                            @endif
                            <div class="observation-meta">
                                <span>{{ $observation->author->full_name }}, {{ $observation->created_at->format('j M Y, H:i') }}</span>
                                @if ($observation->author_id === auth()->id())
                                    <form method="POST" action="{{ route('observations.destroy', $observation) }}" onsubmit="return confirm('Remove this observation?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-link btn-sm">Remove</button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="text-secondary">No observations yet.{{ $canReview ? '' : ' Doctors add them.' }}</p>
                    @endforelse

                    @if ($canReview)
                        <form method="POST" action="{{ route('observations.store', $note) }}" class="finding-form mt-md">
                            @csrf
                            <label for="observation" class="form-label">Observation</label>
                            <textarea id="observation" name="observation" class="form-textarea" rows="3" maxlength="2000" required>{{ old('observation') }}</textarea>
                            <label for="recommendation" class="form-label">Recommendation (optional)</label>
                            <textarea id="recommendation" name="recommendation" class="form-textarea" rows="2" maxlength="2000">{{ old('recommendation') }}</textarea>
                            <button type="submit" class="btn btn-primary btn-sm">Add observation</button>
                        </form>
                    @endif
                </div>
            </section>

            <section class="card" id="rating" aria-labelledby="rating-title">
                <div class="card-header">
                    <div>
                        <h3 id="rating-title">Rate this analysis</h3>
                        <p>
                            @if ($note->feedback->isEmpty())
                                No ratings yet.
                            @else
                                {{ $note->feedback->count() }} {{ Str::plural('rating', $note->feedback->count()) }}:
                                accuracy {{ number_format($note->feedback->avg('accuracy_rating'), 1) }},
                                usefulness {{ number_format($note->feedback->avg('usefulness_rating'), 1) }} out of 5.
                            @endif
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('notes.rate', $note) }}" class="finding-form">
                        @csrf
                        @foreach (['accuracy_rating' => 'How accurate were the findings?', 'usefulness_rating' => 'How useful was the analysis?'] as $field => $question)
                            <fieldset class="star-rating">
                                <legend class="form-label">{{ $question }}</legend>
                                <div class="star-rating-stars">
                                    @for ($stars = 5; $stars >= 1; $stars--)
                                        <input type="radio" id="{{ $field }}-{{ $stars }}" name="{{ $field }}" value="{{ $stars }}"
                                               @checked((int) old($field, $myRating?->{$field}) === $stars)>
                                        <label for="{{ $field }}-{{ $stars }}" title="{{ $stars }} {{ Str::plural('star', $stars) }}">
                                            <span class="sr-only">{{ $stars }} {{ Str::plural('star', $stars) }}</span>
                                        </label>
                                    @endfor
                                </div>
                            </fieldset>
                        @endforeach
                        <label for="comment" class="form-label">Comment (optional)</label>
                        <textarea id="comment" name="comment" class="form-textarea" rows="2" maxlength="1000" placeholder="For example, which finding was wrong or missing">{{ old('comment', $myRating?->comment) }}</textarea>
                        <button type="submit" class="btn btn-primary btn-sm">{{ $myRating ? 'Update my rating' : 'Save rating' }}</button>
                    </form>

                    @if ($note->feedback->where('comment', '!=', null)->isNotEmpty())
                        <div class="rating-comments mt-md">
                            @foreach ($note->feedback->whereNotNull('comment') as $feedback)
                                <p><strong>{{ $feedback->user->full_name }}</strong> ({{ $feedback->accuracy_rating }} and {{ $feedback->usefulness_rating }} stars): {{ $feedback->comment }}</p>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <script>
            // Clicking a highlight shows its finding in the list, and the other way round.
            (function () {
                function activate(id, scrollTo) {
                    document.querySelectorAll('.is-active').forEach(function (el) { el.classList.remove('is-active'); });
                    var mark = document.getElementById('hl-' + id), row = document.getElementById('finding-' + id);
                    [mark, row].forEach(function (el) { if (el) el.classList.add('is-active'); });
                    var target = scrollTo === 'row' ? row : mark;
                    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                document.querySelectorAll('[data-note-text] .hl').forEach(function (mark) {
                    var go = function () { activate(mark.dataset.finding, 'row'); };
                    mark.addEventListener('click', go);
                    mark.addEventListener('keydown', function (e) { if (e.key === 'Enter') go(); });
                });
                document.querySelectorAll('.entity-title').forEach(function (link) {
                    link.addEventListener('click', function (e) { e.preventDefault(); activate(link.closest('[data-finding]').dataset.finding, 'mark'); });
                });
                // After saving a rating or an observation, land on that box. The page's smooth
                // scrolling can stop short of it on a long note, so jump there directly.
                var box = location.hash === '#rating' || location.hash === '#observations' ? document.querySelector(location.hash) : null;
                if (box) window.addEventListener('load', function () { box.scrollIntoView({ behavior: 'instant', block: 'start' }); });
            })();
        </script>
    @endif
</x-app-layout>
