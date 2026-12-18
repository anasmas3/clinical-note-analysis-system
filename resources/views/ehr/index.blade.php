{{--
    Mock EHR (SDD screen 13, FR-41, NFR-29): what the simulated FHIR API sends for a patient, shown as a
    table and as the raw JSON, and an import box for a FHIR bundle (doctors only). Not connected to any
    hospital system.
--}}
@php
    use App\Services\FhirMapper;

    $isDoctor = auth()->user()->roleName() === \App\Models\Role::DOCTOR;
    $path = $patient ? ($type === 'Patient' ? "/api/fhir/Patient/{$patient->mrn}" : "/api/fhir/$type?patient={$patient->mrn}") : null;
    $types = ['Patient' => 'Patient details', 'Condition' => 'Conditions', 'MedicationStatement' => 'Medications', 'Observation' => 'Vital signs'];
    $coded = fn (array $concept, string $system) => collect($concept['coding'] ?? [])->firstWhere('system', $system)['code'] ?? null;
@endphp
<x-app-layout title="Mock EHR">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Mock EHR</h1>
            <p>How CNAS would share records with a hospital system using FHIR R4, the standard most hospital systems use.</p>
        </div>
    </div>

    <div class="alert alert-warning mb-md simulated-banner" role="note">
        <div class="alert-content"><strong>Simulated EHR: not connected to a real hospital system.</strong> The data comes from CNAS's own demo records, and nothing leaves this server.</div>
    </div>

    @include('partials.form-errors')

    <div class="dash-grid">
        <section class="card span-4" aria-labelledby="ask-title">
            <div class="card-header"><h3 id="ask-title">Ask the API</h3></div>
            <div class="card-body">
                <form method="GET" action="{{ route('mock-ehr') }}">
                    <div class="form-group">
                        <label for="patient" class="form-label">Patient</label>
                        <select id="patient" name="patient" class="form-select">
                            @foreach ($patients as $option)
                                <option value="{{ $option->mrn }}" @selected($patient?->is($option))>{{ $option->fullName() }}, MRN {{ $option->mrn }} ({{ $option->notes_count }} {{ Str::plural('note', $option->notes_count) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <fieldset class="form-group">
                        <legend class="form-label">What to fetch</legend>
                        @foreach ($types as $value => $label)
                            <label class="form-check"><input type="radio" name="type" value="{{ $value }}" @checked($type === $value)> {{ $label }} <span class="text-secondary">({{ $value }})</span></label>
                        @endforeach
                    </fieldset>
                    <button type="submit" class="btn btn-primary">Fetch</button>
                </form>

                @if ($path)
                    <h4 class="section-title mt-md">The request</h4>
                    <pre class="code-block">GET {{ $path }}
X-API-Key: your key</pre>
                    <p class="form-hint">Outside this page, the API needs a key. The demo key is <code>CNAS_DEMO_API_KEY</code> in <code>.env</code>.</p>
                @endif
            </div>
        </section>

        <section class="card span-8" aria-labelledby="shows-title">
            <div class="card-header">
                <div>
                    <h3 id="shows-title">What the EHR would show</h3>
                    <p>{{ $patient ? $types[$type].' for '.$patient->fullName().', read from the analysed notes.' : 'There are no patients yet.' }}</p>
                </div>
                @if ($type !== 'Patient' && $response)<span class="badge badge-neutral">{{ $response['total'] }} {{ Str::plural('resource', $response['total']) }}</span>@endif
            </div>
            <div class="card-body">
                @if ($patient && $resources === [])
                    <div class="empty-state"><p>Nothing to send: the analysed notes of this patient have no {{ Str::lower($types[$type]) }}.</p></div>
                @elseif ($patient)
                    <div class="table-container">
                        <table class="data-table">
                            @switch($type)
                                @case('Patient')
                                    <thead><tr><th>Name</th><th>MRN</th><th>Gender</th><th>Born</th></tr></thead>
                                    <tbody>
                                        @foreach ($resources as $r)
                                            <tr><td>{{ $r['name'][0]['given'][0] }} {{ $r['name'][0]['family'] }}</td><td>{{ $r['identifier'][0]['value'] }}</td><td>{{ ucfirst($r['gender']) }}</td><td>{{ \Illuminate\Support\Carbon::parse($r['birthDate'])->format('j M Y') }}</td></tr>
                                        @endforeach
                                    </tbody>
                                    @break
                                @case('Condition')
                                    <thead><tr><th>Condition</th><th>ICD-10</th><th>Status</th><th>Recorded</th></tr></thead>
                                    <tbody>
                                        @foreach ($resources as $r)
                                            @php $verified = $r['verificationStatus']['coding'][0]['code'] === 'confirmed'; @endphp
                                            <tr>
                                                <td>{{ $r['code']['text'] }}</td>
                                                <td>{{ $coded($r['code'], 'http://hl7.org/fhir/sid/icd-10') ?? '–' }}</td>
                                                <td><span class="badge {{ $verified ? 'badge-success' : 'badge-neutral' }}">{{ $verified ? 'Confirmed by a doctor' : 'Found by CNAS' }}</span></td>
                                                <td>{{ \Illuminate\Support\Carbon::parse($r['recordedDate'])->format('j M Y') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    @break
                                @case('MedicationStatement')
                                    <thead><tr><th>Medication</th><th>Dose</th><th>Recorded</th></tr></thead>
                                    <tbody>
                                        @foreach ($resources as $r)
                                            <tr><td>{{ $r['medicationCodeableConcept']['text'] }}</td><td>{{ $r['dosage'][0]['text'] }}</td><td>{{ \Illuminate\Support\Carbon::parse($r['effectiveDateTime'])->format('j M Y') }}</td></tr>
                                        @endforeach
                                    </tbody>
                                    @break
                                @case('Observation')
                                    <thead><tr><th>Vital sign</th><th>Value</th><th>LOINC</th><th>Measured</th></tr></thead>
                                    <tbody>
                                        @foreach ($resources as $r)
                                            @php
                                                $value = isset($r['component'])
                                                    ? $r['component'][0]['valueQuantity']['value'].'/'.$r['component'][1]['valueQuantity']['value'].' mmHg'
                                                    : $r['valueQuantity']['value'].' '.$r['valueQuantity']['unit'];
                                            @endphp
                                            <tr>
                                                <td>{{ $r['code']['text'] }}</td>
                                                <td>{{ $value }} @isset($r['interpretation'])<span class="badge badge-warning">Abnormal</span>@endisset</td>
                                                <td>{{ $r['code']['coding'][0]['code'] }}</td>
                                                <td>{{ \Illuminate\Support\Carbon::parse($r['effectiveDateTime'])->format('j M Y, H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    @break
                            @endswitch
                        </table>
                    </div>
                @endif

                @if ($response)
                    <details class="mt-md">
                        <summary class="btn btn-secondary btn-sm">Show the API response (JSON)</summary>
                        <pre class="code-block code-block-tall" tabindex="0" aria-label="API response">{{ json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                    </details>
                @endif
            </div>
        </section>

        <section class="card span-12" aria-labelledby="import-title">
            <div class="card-header">
                <div>
                    <h3 id="import-title">Import a FHIR bundle</h3>
                    <p>Creates or updates the patients in the bundle. Their conditions, medications and vital signs become a note that CNAS analyses like any other. A patient with an MRN identifier (<code>{{ FhirMapper::MRN_SYSTEM }}</code>) that CNAS knows is updated; any other is added with a new MRN.</p>
                </div>
            </div>
            <div class="card-body">
                @if (session('imported_notes'))
                    <p class="mb-sm">
                        Imported {{ Str::plural('note', count(session('imported_notes'))) }}:
                        @foreach (session('imported_notes') as $noteId)
                            <a href="{{ route('notes.review', $noteId) }}">note #{{ $noteId }}</a>@if (! $loop->last), @endif
                        @endforeach
                    </p>
                @endif
                @if ($isDoctor)
                    <form method="POST" action="{{ route('mock-ehr.import') }}">
                        @csrf
                        <label for="bundle" class="form-label">Bundle (JSON)</label>
                        <textarea id="bundle" name="bundle" rows="14" required class="form-textarea code-input" spellcheck="false"
                                  data-sample="{{ json_encode(FhirMapper::sampleBundle(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}">{{ $sample }}</textarea>
                        <p class="form-hint">The sample adds a fictional patient, Nadia Farouk, with two conditions, two medications and two vital signs.</p>
                        <div class="flex gap-sm mt-sm">
                            <button type="submit" class="btn btn-primary">Import bundle</button>
                            <button type="button" class="btn btn-secondary" data-load-sample>Load the sample again</button>
                        </div>
                    </form>
                    <script>
                        document.querySelector('[data-load-sample]').addEventListener('click', function () {
                            var box = document.getElementById('bundle');
                            box.value = box.dataset.sample;
                            box.focus();
                        });
                    </script>
                @else
                    <p class="text-secondary">Only doctors import bundles. The admin can read what the API sends (SDD 8.2).</p>
                @endif
            </div>
        </section>
    </div>
</x-app-layout>
