<?php

namespace App\Services;

/**
 * SDD 3.2: exports a report as PDF (dompdf) or Excel (PhpSpreadsheet) (FR-36).
 */
class ReportExporter
{
    /** @param  array<string, mixed>  $report */
    public function toPdf(array $report): string
    {
        throw new \LogicException(__METHOD__.' is built in step 4.');
    }

    /** @param  array<string, mixed>  $report */
    public function toExcel(array $report): string
    {
        throw new \LogicException(__METHOD__.' is built in step 4.');
    }
}
