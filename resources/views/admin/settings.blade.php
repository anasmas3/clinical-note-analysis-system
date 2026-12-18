{{-- System settings (SDD screen 16, FR-10). Every change is written to the audit log. --}}
@php
    $checkboxes = ['ocr_enabled', 'ml_enabled'];
    // The descriptions in config/cnas.php describe the stored value; these read better next to a tick box
    $hints = [
        'ocr_enabled' => 'When off, image uploads are refused and only text, Word and PDF files are read.',
        'ml_enabled' => 'Adds the findings of a local scispaCy service next to the rules. Off unless the service is installed.',
        'allowed_file_types' => 'Which files doctors and nurses can upload as notes.',
    ];
@endphp
<x-app-layout title="System Settings">
    <div class="page-header">
        <div class="page-header-left">
            <h1>System settings</h1>
            <p>Changes apply from the next request. Each change is written to the audit log with your name. The alert thresholds are for the course demonstration and are not clinical guidance.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf @method('PATCH')

        <div class="dash-grid">
            @foreach ($groups as $group => $settings)
                <section class="card {{ $group === 'Alert thresholds' ? 'span-12' : 'span-4' }}" aria-labelledby="group-{{ $loop->index }}">
                    <div class="card-header"><h3 id="group-{{ $loop->index }}">{{ $group }}</h3></div>
                    <div class="card-body {{ $group === 'Alert thresholds' ? 'settings-grid' : '' }}">
                        @foreach ($settings as $key => [$label])
                            @php
                                $value = old($key, $values[$key]);
                                $row = $rows[$key] ?? null;
                            @endphp
                            <div class="form-group">
                                @if (in_array($key, $checkboxes, true))
                                    <label class="form-check">
                                        <input type="checkbox" name="{{ $key }}" value="1" @checked((bool) $value)>
                                        {{ $label }}
                                    </label>
                                @elseif ($key === 'allowed_file_types')
                                    <fieldset class="plain-fieldset">
                                        <legend class="form-label">{{ $label }}</legend>
                                        @php $chosen = old($key, explode(',', (string) $values[$key])); @endphp
                                        <div class="flex gap-sm flex-wrap">
                                            @foreach ($fileTypes as $type)
                                                <label class="form-check"><input type="checkbox" name="allowed_file_types[]" value="{{ $type }}" @checked(in_array($type, (array) $chosen, true))> .{{ $type }}</label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @else
                                    <label for="{{ $key }}" class="form-label">{{ $label }}</label>
                                    <input id="{{ $key }}" name="{{ $key }}" value="{{ $value }}" class="form-input"
                                           @if ($key === 'ml_url') type="url" maxlength="255" @else type="number" step="{{ $key === 'temp_fever_c' ? '0.1' : '1' }}" @endif required>
                                @endif
                                <p class="form-hint">
                                    {{ $hints[$key] ?? config("cnas.settings.$key.description") }}
                                    @if ($row?->updater) Last changed by {{ $row->updater->full_name }} on {{ $row->updated_at->format('j M Y') }}. @endif
                                </p>
                                @error($key) <p class="form-error">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <div class="flex gap-sm mt-md">
            <button type="submit" class="btn btn-primary">Save settings</button>
            <a href="{{ route('admin.settings') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</x-app-layout>
