<?php

namespace App\Services;

use App\Models\Patient;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * SDD 3.2: exports a report as PDF (dompdf), CSV or Excel (PhpSpreadsheet),
 * and a single patient's summary as PDF (FR-39).
 */
class ReportExporter
{
    /** @param  array<string, mixed>  $report  from ReportBuilder::build() */
    public function toPdf(array $report): string
    {
        return $this->pdf(view('reports.pdf', ['report' => $report])->render(), 'landscape');
    }

    /** @param  array<string, mixed>  $report */
    public function toCsv(array $report): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");   // so Excel opens the file as UTF-8
        fputcsv($out, [$report['title'].'. '.$report['filters']], escape: '');
        fputcsv($out, $report['columns'], escape: '');
        foreach ($report['rows'] as $row) {
            fputcsv($out, array_map($this->safeCell(...), $row), escape: '');
        }
        rewind($out);

        return stream_get_contents($out);
    }

    /** @param  array<string, mixed>  $report */
    public function toExcel(array $report): string
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr($report['title'], 0, 31));
        $sheet->setCellValue('A1', $report['title']);
        $sheet->setCellValue('A2', $report['filters']);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->fromArray($report['columns'], null, 'A4');
        $sheet->getStyle('A4:'.$sheet->getHighestColumn().'4')->getFont()->setBold(true);

        $rows = array_map(fn ($row) => array_map(fn ($cell) => is_numeric($cell) ? $cell + 0 : $this->safeCell($cell), $row), $report['rows']);
        if ($rows) {
            $sheet->fromArray($rows, null, 'A5', true);
        }
        foreach (range('A', $sheet->getHighestColumn()) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        ob_start();
        (new Xlsx($book))->save('php://output');

        return ob_get_clean();
    }

    /** FR-39: one patient's record as a PDF: details, allergies, diagnoses, medications, vital signs, notes and observations. */
    public function patientSummary(Patient $patient): string
    {
        $patient->load([
            'allergies',
            'notes' => fn ($q) => $q->with(['author', 'observations.author'])->orderBy('created_at'),
            'notes.entities' => fn ($q) => $q->with('term')->where('is_negated', false)->whereIn('category', ['diagnosis', 'history', 'medication', 'treatment_plan']),
            'vitalSigns' => fn ($q) => $q->orderBy('recorded_at'),
        ]);

        return $this->pdf(view('reports.patient-pdf', ['patient' => $patient])->render(), 'portrait');
    }

    /** The patient's own summary from the portal (FR-54): reviewed notes only, in plain words. */
    public function portalSummary(Patient $patient): string
    {
        return $this->pdf(view('portal.pdf', app(PatientRecordService::class)->for($patient))->render(), 'portrait');
    }

    private function pdf(string $html, string $orientation): string
    {
        $options = new Options;
        $options->setIsRemoteEnabled(false);   // never fetch outside files
        $options->setDefaultFont('DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', $orientation);
        $pdf->render();

        return $pdf->output();
    }

    /** A cell that starts with = + - or @ would run as a formula in Excel, so it gets a leading quote. */
    private function safeCell(mixed $cell): mixed
    {
        return is_string($cell) && ! is_numeric($cell) && preg_match('/^[=+\-@\t\r]/', $cell) ? "'".$cell : $cell;
    }
}
