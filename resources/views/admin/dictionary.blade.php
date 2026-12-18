{{-- Dictionary management (SDD screen 19): the terms the analysis engine looks for, with their other names (synonyms and abbreviations). --}}
@php
    use App\Models\MedicalTerm;
    use App\Services\DictionaryService;

    $categoryLabels = ['symptom' => 'Symptom', 'diagnosis' => 'Diagnosis', 'medication' => 'Medication', 'procedure' => 'Procedure', 'body_part' => 'Body part'];
@endphp
<x-app-layout title="Dictionary">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Dictionary</h1>
            <p>{{ $total }} terms and {{ $synonyms }} other names. The analysis reads the dictionary for every note, so a change here applies to the next note analysed. Notes already analysed change only when they are analysed again.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="dash-grid">
        <div class="span-8">
            <div class="filter-panel">
                <form method="GET" action="{{ route('admin.dictionary') }}" class="search-bar">
                    <div class="search-input-wrapper">
                        <span class="search-icon"><x-icon name="search" /></span>
                        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-input" placeholder="Search a term, other name or ICD-10 code" aria-label="Search the dictionary">
                    </div>
                    <div class="filter-group">
                        <select name="category" class="form-select" aria-label="Filter by category">
                            <option value="">All categories</option>
                            @foreach (MedicalTerm::CATEGORIES as $category)
                                <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $categoryLabels[$category] }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-secondary">Search</button>
                        @if (array_filter($filters))
                            <a href="{{ route('admin.dictionary') }}" class="btn btn-link">Clear</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Terms</h3>
                    <span class="badge badge-neutral">{{ $terms->total() }} {{ Str::plural('term', $terms->total()) }}</span>
                </div>
                <div class="card-body" style="padding-top: 4px;">
                    @forelse ($terms as $term)
                        <article class="dictionary-term">
                            <div class="dictionary-term-head">
                                <div>
                                    <strong>{{ $term->term }}</strong>
                                    <span class="text-secondary text-small">{{ $categoryLabels[$term->category] }}@if ($term->icd10_code), ICD-10 {{ $term->icd10_code }}@endif.</span>
                                    @if ($term->is_critical)<span class="badge badge-error">Critical</span>@endif
                                </div>
                                <span class="text-secondary text-small">Found {{ $term->entities_count }} {{ Str::plural('time', $term->entities_count) }}</span>
                            </div>
                            <div class="synonym-list">
                                @foreach ($term->synonyms->sortBy('synonym') as $synonym)
                                    <span class="synonym-chip" title="{{ DictionaryService::isAbbreviation($synonym->synonym) ? 'Abbreviation: matched only in this exact case' : 'Other name' }}">
                                        {{ $synonym->synonym }}
                                        <form method="POST" action="{{ route('admin.dictionary.synonyms.destroy', $synonym) }}" onsubmit="return confirm('Remove “{{ e($synonym->synonym) }}”?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" aria-label="Remove {{ $synonym->synonym }}">&times;</button>
                                        </form>
                                    </span>
                                @endforeach
                                <details class="inline-details">
                                    <summary class="btn btn-ghost btn-sm">Add a name</summary>
                                    <form method="POST" action="{{ route('admin.dictionary.synonyms.store', $term) }}" class="flex gap-xs mt-sm">
                                        @csrf
                                        <input name="synonym" class="form-input" maxlength="100" required aria-label="Another name for {{ $term->term }}" placeholder="For example HTN">
                                        <button type="submit" class="btn btn-secondary btn-sm">Add</button>
                                    </form>
                                </details>
                                <details class="inline-details">
                                    <summary class="btn btn-ghost btn-sm">Edit</summary>
                                    <form method="POST" action="{{ route('admin.dictionary.update', $term) }}" class="flex gap-xs flex-wrap mt-sm">
                                        @csrf @method('PATCH')
                                        <select name="category" class="form-select" aria-label="Category">
                                            @foreach (MedicalTerm::CATEGORIES as $category)
                                                <option value="{{ $category }}" @selected($term->category === $category)>{{ $categoryLabels[$category] }}</option>
                                            @endforeach
                                        </select>
                                        <input name="icd10_code" class="form-input" value="{{ $term->icd10_code }}" maxlength="10" aria-label="ICD-10 code" placeholder="ICD-10" style="width: 110px;">
                                        <label class="form-check"><input type="checkbox" name="is_critical" value="1" @checked($term->is_critical)> Critical</label>
                                        <button type="submit" class="btn btn-secondary btn-sm">Save</button>
                                    </form>
                                </details>
                            </div>
                        </article>
                    @empty
                        <div class="empty-state"><p>No term matches. You can add it with the form on this page.</p></div>
                    @endforelse
                </div>
            </div>
            <div class="mt-md">{{ $terms->links('partials.pagination') }}</div>
        </div>

        <div class="span-4">
            <section class="card" aria-labelledby="add-title">
                <div class="card-header"><h3 id="add-title">Add a term</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.dictionary.store') }}">
                        @csrf
                        <div class="form-group">
                            <label for="term" class="form-label">Term</label>
                            <input id="term" name="term" class="form-input" maxlength="150" required value="{{ old('term') }}" placeholder="For example salbutamol">
                        </div>
                        <div class="form-group">
                            <label for="new-category" class="form-label">Category</label>
                            <select id="new-category" name="category" class="form-select" required>
                                @foreach (MedicalTerm::CATEGORIES as $category)
                                    <option value="{{ $category }}" @selected(old('category') === $category)>{{ $categoryLabels[$category] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="icd10_code" class="form-label">ICD-10 code (optional)</label>
                            <input id="icd10_code" name="icd10_code" class="form-input" maxlength="10" value="{{ old('icd10_code') }}" placeholder="For example J45.9">
                        </div>
                        <label class="form-check mb-md"><input type="checkbox" name="is_critical" value="1" @checked(old('is_critical'))> Critical: raise an alert when found</label>
                        <button type="submit" class="btn btn-primary">Add term</button>
                    </form>
                    <p class="form-hint mt-md">Short names with two or more capitals, like HTN or SOB, are abbreviations: CNAS matches them only when written in capitals.</p>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
