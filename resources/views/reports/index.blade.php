{{-- Report builder (SDD screen 11 and 7.4, FR-38, FR-39): choose a report and filters, see a chart and table, export as PDF, CSV or Excel. --}}
@php
    use App\Services\ReportBuilder;

    $query = array_filter($filters, fn ($v) => $v !== null && $v !== '');
@endphp
<x-app-layout title="Reports">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Reports</h1>
            <p>Built from the analysed notes. Choose a report and filters, then export it.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="report-layout">
        <section class="card report-filters" aria-labelledby="filters-title">
            <div class="card-header"><h3 id="filters-title">Report and filters</h3></div>
            <div class="card-body">
                <form method="GET" action="{{ route('reports.index') }}" id="report-form">
                    <fieldset class="form-group">
                        <legend class="form-label">Report</legend>
                        @foreach (ReportBuilder::TYPES as $type => $label)
                            <label class="form-check"><input type="radio" name="type" value="{{ $type }}" @checked($filters['type'] === $type)> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    <div class="form-group" data-for="efficacy">
                        <label for="medication" class="form-label">Medication</label>
                        <select id="medication" name="medication" class="form-select">
                            <option value="">Choose a medication</option>
                            @foreach ($medications as $term)
                                <option value="{{ $term->id }}" @selected($filters['medication'] === $term->id)>{{ $term->term }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="from" class="form-label">Notes from</label>
                            <input type="date" id="from" name="from" value="{{ $filters['from'] }}" class="form-input">
                        </div>
                        <div class="form-group">
                            <label for="to" class="form-label">Notes until</label>
                            <input type="date" id="to" name="to" value="{{ $filters['to'] }}" class="form-input">
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="age_group" class="form-label">Age group</label>
                            <select id="age_group" name="age_group" class="form-select">
                                <option value="">All ages</option>
                                @foreach (array_keys(ReportBuilder::AGE_GROUPS) as $group)
                                    <option value="{{ $group }}" @selected($filters['age_group'] === $group)>{{ $group }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="gender" class="form-label">Gender</label>
                            <select id="gender" name="gender" class="form-select">
                                <option value="">All</option>
                                <option value="female" @selected($filters['gender'] === 'female')>Female</option>
                                <option value="male" @selected($filters['gender'] === 'male')>Male</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="diagnosis" class="form-label">Diagnosis</label>
                        <select id="diagnosis" name="diagnosis" class="form-select">
                            <option value="">Any diagnosis</option>
                            @foreach ($diagnoses as $term)
                                <option value="{{ $term->id }}" @selected($filters['diagnosis'] === $term->id)>{{ $term->term }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-sm">
                        <button type="submit" class="btn btn-primary">Show report</button>
                        <a href="{{ route('reports.index', ['type' => $filters['type']]) }}" class="btn btn-link">Clear filters</a>
                    </div>
                </form>
            </div>
        </section>

        <section class="card" aria-labelledby="report-title">
            <div class="card-header">
                <div>
                    <h3 id="report-title">{{ $report['title'] }}</h3>
                    <p>{{ $report['filters'] }}</p>
                </div>
                <div class="flex gap-xs flex-wrap">
                    @foreach (['pdf' => 'PDF', 'csv' => 'CSV', 'xlsx' => 'Excel'] as $format => $label)
                        <a href="{{ route('reports.export', ['format' => $format] + $query) }}" class="btn btn-secondary btn-sm">Export {{ $label }}</a>
                    @endforeach
                </div>
            </div>
            <div class="card-body">
                @if ($report['note'])
                    <div class="alert alert-info mb-md"><div class="alert-content">{{ $report['note'] }}</div></div>
                @endif
                @if ($report['chart'])
                    <h4 class="chart-title">{{ $report['chartLabel'] }}</h4>
                    <x-bar-chart :data="$report['chart']" :label="$report['chartLabel']" />
                @endif
                @if ($report['rows'])
                    <div class="table-container mt-md">
                        <table class="data-table">
                            <thead>
                                <tr>@foreach ($report['columns'] as $column)<th scope="col">{{ $column }}</th>@endforeach</tr>
                            </thead>
                            <tbody>
                                @foreach ($report['rows'] as $row)
                                    <tr @class(['report-total' => $loop->last && $report['type'] === 'demographics'])>
                                        @foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif (! $report['note'])
                    <div class="empty-state"><p>No data matches these filters. Try a wider date range or fewer filters.</p></div>
                @endif
            </div>
        </section>
    </div>

    <script>
        // The medication field is only for the treatment efficacy report.
        (function () {
            var form = document.getElementById('report-form');
            var update = function () {
                var type = form.querySelector('input[name="type"]:checked').value;
                form.querySelectorAll('[data-for]').forEach(function (el) { el.hidden = el.dataset.for !== type; });
            };
            form.querySelectorAll('input[name="type"]').forEach(function (r) { r.addEventListener('change', update); });
            update();
        })();
    </script>
</x-app-layout>
