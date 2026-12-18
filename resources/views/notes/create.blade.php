{{-- New note (SDD screen 6, FR-14 to FR-16): type it, or upload a file or a scan. --}}
@php
    $input = old('input', 'typed');
    $typeLabels = ['progress' => 'Progress note', 'admission' => 'Admission note', 'discharge' => 'Discharge note', 'nursing' => 'Nursing note'];
@endphp
<x-app-layout title="New Note">
    <div class="page-header">
        <div class="page-header-left">
            <h1>New note</h1>
            <p>Write or upload a note. CNAS saves it, then marks the findings for you to check.</p>
        </div>
    </div>

    @include('partials.form-errors')

    @if ($appointment)
        <div class="alert alert-info" role="status">
            <div class="alert-content">For the appointment of {{ $appointment->patientName() }} on {{ $appointment->when() }}: {{ $appointment->reason }}</div>
        </div>
    @endif

    <div class="card" style="max-width: 900px;">
        <div class="card-body">
            <form method="POST" action="{{ route('notes.store') }}" enctype="multipart/form-data" data-note-form>
                @csrf
                @if ($appointment)
                    <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">
                @endif
                <div class="form-grid">
                    <div class="form-group">
                        <label for="patient_id" class="form-label">Patient <span class="required">*</span></label>
                        <select id="patient_id" name="patient_id" class="form-select" required>
                            <option value="">Choose a patient</option>
                            @foreach ($patients as $patient)
                                <option value="{{ $patient->id }}" @selected((int) old('patient_id', $selected) === $patient->id)>{{ $patient->last_name }}, {{ $patient->first_name }} (MRN {{ $patient->mrn }})</option>
                            @endforeach
                        </select>
                        <p class="form-hint">Not listed? <a href="{{ route('patients.create') }}">Add the patient first</a>.</p>
                    </div>
                    <div class="form-group">
                        <label for="note_type" class="form-label">Note type <span class="required">*</span></label>
                        <select id="note_type" name="note_type" class="form-select" required>
                            @foreach ($typeLabels as $value => $label)
                                <option value="{{ $value }}" @selected(old('note_type', 'progress') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <fieldset class="form-group">
                    <legend class="form-label">How do you want to add it?</legend>
                    <div class="tabs" role="radiogroup">
                        <label class="tab {{ $input === 'typed' ? 'active' : '' }}"><input type="radio" name="input" value="typed" class="sr-only" @checked($input === 'typed')> Type the note</label>
                        <label class="tab {{ $input === 'upload' ? 'active' : '' }}"><input type="radio" name="input" value="upload" class="sr-only" @checked($input === 'upload')> Upload a file</label>
                    </div>
                </fieldset>

                <div class="form-group" data-input-panel="typed" @if ($input !== 'typed') hidden @endif>
                    <label for="raw_text" class="form-label">Note text</label>
                    <textarea id="raw_text" name="raw_text" class="form-textarea note-editor" rows="16" maxlength="100000"
                        placeholder="Pt c/o chest pain x2 days. Denies fever. BP 165/100, HR 92. Hx of HTN, on amlodipine 5mg daily.">{{ old('raw_text') }}</textarea>
                    <p class="form-hint">Headings such as "History:", "Medications:", "Exam:", "Assessment:" and "Plan:" help CNAS place each finding.</p>
                </div>

                <div class="form-group" data-input-panel="upload" @if ($input !== 'upload') hidden @endif>
                    <label for="file" class="form-label">File</label>
                    <input id="file" name="file" type="file" class="form-input" accept="{{ collect($fileTypes)->map(fn ($t) => '.'.$t)->implode(',') }}">
                    <p class="form-hint">
                        {{ ucfirst($fileTypesSentence) }}, up to {{ $maxMb }} MB.
                        @if ($ocrAvailable)
                            Scans are read with OCR, and you check the text before it is analysed.
                        @else
                            <strong>OCR is not available, so scans cannot be read.</strong> Upload a text file or type the note instead.
                        @endif
                    </p>
                </div>

                <div class="flex gap-sm mt-md">
                    <button type="submit" class="btn btn-primary">Save and analyse</button>
                    <a href="{{ url()->previous() === url()->current() ? route('dashboard') : url()->previous() }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Show the text box or the file field, depending on the choice above.
        document.querySelectorAll('[data-note-form] input[name="input"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                document.querySelectorAll('[data-input-panel]').forEach(function (panel) {
                    panel.hidden = panel.dataset.inputPanel !== radio.value;
                });
                document.querySelectorAll('[data-note-form] .tab').forEach(function (tab) {
                    tab.classList.toggle('active', tab.contains(radio));
                });
            });
        });
    </script>
</x-app-layout>
