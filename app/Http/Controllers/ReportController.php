<?php

namespace App\Http\Controllers;

use App\Models\MedicalTerm;
use App\Models\Patient;
use App\Services\AuditLogger;
use App\Services\ReportBuilder;
use App\Services\ReportExporter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The report builder (SDD screen 11 and 7.4, FR-38) and exports (FR-39).
 * Doctors and Admins open reports; Doctors and Nurses export a patient summary.
 */
class ReportController extends Controller
{
    public function __construct(private ReportBuilder $builder, private ReportExporter $exporter, private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('reports.index', [
            'filters' => $filters,
            'report' => $this->builder->build($filters),
            'diagnoses' => MedicalTerm::where('category', 'diagnosis')->orderBy('term')->get(['id', 'term']),
            'medications' => MedicalTerm::where('category', 'medication')->orderBy('term')->get(['id', 'term']),
        ]);
    }

    public function export(Request $request, string $format): Response
    {
        $report = $this->builder->build($this->filters($request));
        $this->audit->log('export');

        $name = str($report['title'])->slug().'-'.now()->format('Y-m-d').'.'.$format;
        [$body, $type] = match ($format) {
            'pdf' => [$this->exporter->toPdf($report), 'application/pdf'],
            'csv' => [$this->exporter->toCsv($report), 'text/csv; charset=UTF-8'],
            'xlsx' => [$this->exporter->toExcel($report), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        };

        return response($body, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** FR-39: one patient's summary as PDF. */
    public function patientSummary(Patient $patient): Response
    {
        $this->audit->log('export', $patient);

        return response($this->exporter->patientSummary($patient), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="patient-'.$patient->mrn.'-summary.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return array{type: string, from: ?string, to: ?string, age_group: ?string, gender: ?string, diagnosis: ?int, medication: ?int} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(ReportBuilder::TYPES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'age_group' => ['nullable', Rule::in(array_keys(ReportBuilder::AGE_GROUPS))],
            'gender' => ['nullable', Rule::in(['female', 'male'])],
            'diagnosis' => ['nullable', 'integer', Rule::exists('medical_terms', 'id')->where('category', 'diagnosis')],
            'medication' => ['nullable', 'integer', Rule::exists('medical_terms', 'id')->where('category', 'medication')],
        ], ['to.after_or_equal' => 'The end date must be on or after the start date.']);

        return [
            'type' => $data['type'] ?? 'demographics',
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
            'age_group' => $data['age_group'] ?? null,
            'gender' => $data['gender'] ?? null,
            'diagnosis' => isset($data['diagnosis']) ? (int) $data['diagnosis'] : null,
            'medication' => isset($data['medication']) ? (int) $data['medication'] : null,
        ];
    }
}
