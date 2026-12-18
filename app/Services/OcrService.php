<?php

namespace App\Services;

/**
 * SDD 5.2: runs Tesseract (English) on an image. Confidence is the average word
 * confidence. When OCR is off or Tesseract is missing, uploads are refused with
 * "OCR is not available".
 */
class OcrService
{
    /** @return array{text: string, confidence: float} */
    public function read(string $imagePath): array
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }

    public function isAvailable(): bool
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
