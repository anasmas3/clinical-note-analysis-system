<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * SDD 5.2, FR-16: reads a scanned image with Tesseract (English). The
 * confidence is the average word confidence that Tesseract reports, 0-100.
 * When OCR is turned off in the settings or Tesseract is missing, image
 * uploads are refused with "OCR is not available" (NFR-22).
 * The Tesseract program is set with CNAS_TESSERACT_PATH (default: "tesseract" on the PATH).
 */
class OcrService
{
    private ?bool $installed = null;

    public function __construct(private SettingsService $settings) {}

    /** @return array{text: string, confidence: float} */
    public function read(string $imagePath): array
    {
        if (! $this->isAvailable()) {
            throw new RuntimeException('OCR is not available. Type the note instead, or ask the administrator to turn OCR on.');
        }

        $result = Process::timeout(60)->run([$this->program(), $imagePath, 'stdout', '-l', 'eng', 'tsv']);
        if (! $result->successful()) {
            throw new RuntimeException('The image could not be read. Check that it is a clear .jpg or .png scan and try again.');
        }

        return self::parseTsv($result->output());
    }

    public function isAvailable(): bool
    {
        if ((int) $this->settings->get('ocr_enabled') !== 1) {
            return false;
        }

        return $this->installed ??= Process::timeout(10)->run([$this->program(), '--version'])->successful();
    }

    /**
     * Rebuilds the text from Tesseract's TSV output: one line per text line,
     * a blank line between paragraphs. Words with confidence -1 are layout rows.
     *
     * @return array{text: string, confidence: float}
     */
    public static function parseTsv(string $tsv): array
    {
        $lines = [];
        $confidences = [];

        foreach (array_slice(preg_split('/\R/', trim($tsv)), 1) as $row) {
            $cols = explode("\t", $row);
            if (count($cols) < 12 || (int) $cols[0] !== 5 || trim($cols[11]) === '' || (float) $cols[10] < 0) {
                continue;
            }
            [$block, $paragraph, $line] = [$cols[2], $cols[3], $cols[4]];
            $lines["$block.$paragraph"]["$line"][] = $cols[11];
            $confidences[] = (float) $cols[10];
        }

        $paragraphs = array_map(
            fn ($paragraphLines) => implode("\n", array_map(fn ($words) => implode(' ', $words), $paragraphLines)),
            $lines
        );

        return [
            'text' => implode("\n\n", $paragraphs),
            'confidence' => $confidences === [] ? 0.0 : round(array_sum($confidences) / count($confidences), 2),
        ];
    }

    private function program(): string
    {
        return (string) config('cnas.tesseract_path');
    }
}
