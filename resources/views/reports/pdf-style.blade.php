{{-- Shared look of the PDF exports (dompdf reads only simple CSS). --}}
<style>
    @page { margin: 22mm 16mm 20mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #1C2541; }
    h1 { font-size: 17pt; margin: 0 0 4pt; }
    h2 { font-size: 12pt; margin: 16pt 0 6pt; color: #2C5FD6; }
    p { margin: 0 0 6pt; line-height: 1.4; }
    .muted { color: #5B6683; font-size: 9pt; }
    table { width: 100%; border-collapse: collapse; margin-top: 6pt; }
    th { text-align: left; background: #E4EDFE; padding: 5pt 6pt; font-size: 9pt; }
    td { padding: 5pt 6pt; border-bottom: 0.5pt solid #D5DBE8; vertical-align: top; }
    .bar { background: #3D76F4; height: 9pt; }
    .total td { font-weight: bold; }
    .footer { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 8pt; color: #5B6683; }
    .box { border: 0.5pt solid #D5DBE8; padding: 6pt 8pt; margin-bottom: 6pt; }
</style>
