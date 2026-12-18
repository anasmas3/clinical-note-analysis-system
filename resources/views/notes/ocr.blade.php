{{-- OCR check (SDD screen 7, FR-16): the text read from a scan, with its confidence, to correct before analysis. --}}
<x-app-layout title="Check Scanned Text">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Check the scanned text</h1>
            <p>{{ $note->patient->fullName() }}, MRN {{ $note->patient->mrn }}. Correct anything OCR misread, then analyse the note.</p>
        </div>
    </div>

    @include('partials.form-errors')

    @if ($file->ocr_confidence < $threshold)
        <div class="alert alert-warning" role="status">
            <div class="alert-content">
                <strong>Low OCR confidence: {{ number_format($file->ocr_confidence, 0) }}%.</strong>
                Compare the text with the scan carefully; misread words, numbers and doses are likely.
            </div>
        </div>
    @endif

    <div class="workspace-container">
        <div class="workspace-panel">
            <div class="workspace-panel-header">
                <h3>Scan</h3>
                <a href="{{ route('notes.files.download', [$note, $file]) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Open full size</a>
            </div>
            <div class="workspace-panel-body">
                <img src="{{ route('notes.files.download', [$note, $file]) }}" alt="The uploaded scan, {{ $file->original_name }}" class="scan-preview">
            </div>
        </div>

        <div class="workspace-panel">
            <div class="workspace-panel-header">
                <h3>Recognised text</h3>
                <span class="badge {{ $file->ocr_confidence < $threshold ? 'badge-warning' : 'badge-success' }}">{{ number_format($file->ocr_confidence, 0) }}% confidence</span>
            </div>
            <div class="workspace-panel-body">
                <form method="POST" action="{{ route('notes.ocr.confirm', $note) }}">
                    @csrf
                    <label for="raw_text" class="sr-only">Recognised text</label>
                    <textarea id="raw_text" name="raw_text" class="form-textarea note-editor" rows="20" maxlength="100000" required>{{ old('raw_text', trim($note->raw_text)) }}</textarea>
                    <div class="flex gap-sm mt-md">
                        <button type="submit" class="btn btn-primary">Analyse this text</button>
                        <a href="{{ route('patients.show', $note->patient) }}" class="btn btn-secondary">Later</a>
                    </div>
                    <p class="form-hint mt-sm">The note is already saved as a draft. Choosing "Later" keeps it as a draft.</p>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
