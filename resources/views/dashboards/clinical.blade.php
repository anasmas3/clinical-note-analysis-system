{{-- Doctor and Nurse dashboard. The note, alert and review figures arrive with step 3. --}}
<x-app-layout title="Clinical Workspace Dashboard">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Hello, {{ Auth::user()->firstName() }}</h1>
            <p>{{ now()->format('l, j F') }}. Your clinical workspace.</p>
        </div>
    </div>

    <div class="dash-grid">
        @foreach ([
            ['Notes analysed', 'How many of your notes CNAS has read and marked.'],
            ['Open alerts', 'Critical findings, abnormal vitals and drug-allergy conflicts to acknowledge.'],
            ['Waiting for review', 'Analysed notes whose findings you have not checked yet.'],
        ] as [$label, $note])
            <div class="stat-card span-4">
                <div class="stat-card-label">{{ $label }}</div>
                <div class="stat-card-value">–</div>
                <p class="stat-card-note">{{ $note }} Counted from step 3.</p>
            </div>
        @endforeach

        <div class="card span-8">
            <div class="card-header">
                <div>
                    <h3>How a note is checked</h3>
                    <p>CNAS suggests; you decide. Nothing goes into the record until you accept it.</p>
                </div>
            </div>
            <div class="card-body">
                @foreach ([
                    ['upload', 'Write or upload the note', 'Type it, or upload a .txt, .docx, .pdf or a scanned image.'],
                    ['search', 'CNAS marks what it finds', 'Diagnoses, medications with doses, allergies, symptoms and vital signs, highlighted in the text.'],
                    ['check', 'You accept, edit or reject each finding', 'Negated and family-history findings are marked so they are not mistaken for the patient\'s own.'],
                ] as $i => [$icon, $title, $sub])
                    <div class="list-row">
                        <span class="list-row-icon"><x-icon :name="$icon" /></span>
                        <div class="list-row-main">
                            <div class="list-row-title">{{ $i + 1 }}. {{ $title }}</div>
                            <div class="list-row-sub">{{ $sub }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="dash-stack span-4">
            <div class="feature-card">
                <h2>Start with a note</h2>
                <p>Upload a clinical note and review what CNAS finds in it.</p>
                <div class="feature-card-action">
                    @if (Route::has('notes.create'))
                        <a href="{{ route('notes.create') }}" class="btn btn-glass">New note</a>
                    @else
                        <span class="btn btn-glass" aria-disabled="true">Note upload arrives in step 3</span>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3>This week</h3></div>
                <div class="card-body" style="padding-top: 8px;">
                    @include('partials.week-strip')
                    <p class="stat-card-note">
                        @if (Auth::user()->hasRole('doctor'))
                            Your appointments will show here once booking arrives in step 6.
                        @else
                            Patients you work with will show here once notes arrive in step 3.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
