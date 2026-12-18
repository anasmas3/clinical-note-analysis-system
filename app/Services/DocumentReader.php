<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextBreak;
use PhpOffice\PhpWord\IOFactory;
use RuntimeException;
use Smalot\PdfParser\Parser as PdfParser;

/**
 * SDD 5.2, FR-15: reads an uploaded file as plain text. Picks the reader by the
 * real MIME type (finfo), not the file name: PhpWord for .docx,
 * smalot/pdfparser for .pdf, a plain read for .txt. Images go to OcrService.
 */
class DocumentReader
{
    public const TEXT_TYPES = ['text/plain'];

    public const DOCX_TYPES = ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'];

    public const PDF_TYPES = ['application/pdf'];

    public const IMAGE_TYPES = ['image/jpeg', 'image/png'];

    /** The file's real type, read from its content. */
    public static function mimeType(UploadedFile $file): string
    {
        return (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
    }

    public static function isImage(UploadedFile $file): bool
    {
        return in_array(self::mimeType($file), self::IMAGE_TYPES, true);
    }

    public function read(UploadedFile $file): string
    {
        $mime = self::mimeType($file);
        $path = $file->getRealPath();

        $text = match (true) {
            in_array($mime, self::TEXT_TYPES, true) => $this->readText($path),
            in_array($mime, self::DOCX_TYPES, true) => $this->readDocx($path),
            in_array($mime, self::PDF_TYPES, true) => $this->readPdf($path),
            default => throw new RuntimeException('This file type cannot be read. Upload a .txt, .docx or .pdf file, or a .jpg or .png scan.'),
        };

        $text = trim(preg_replace("/[ \t]+\n/", "\n", str_replace(["\r\n", "\r"], "\n", $text)));
        if ($text === '') {
            throw new RuntimeException('No text was found in this file. If it is a scanned page, upload it as a .jpg or .png image so it can be read with OCR.');
        }

        return $text;
    }

    private function readText(string $path): string
    {
        $text = (string) file_get_contents($path);
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);   // byte-order mark

        return mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }

    private function readDocx(string $path): string
    {
        try {
            $document = IOFactory::load($path, 'Word2007');
        } catch (\Throwable) {
            throw new RuntimeException('This Word file could not be opened. Save it again as .docx and upload it.');
        }

        $lines = [];
        foreach ($document->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $lines[] = $this->elementText($element);
            }
        }

        return implode("\n", $lines);
    }

    /** Text of a paragraph, table or other element, in reading order. */
    private function elementText(object $element): string
    {
        if ($element instanceof Text) {
            return $element->getText();
        }
        if ($element instanceof TextBreak) {
            return "\n";
        }
        if ($element instanceof \PhpOffice\PhpWord\Element\Table) {
            $rows = [];
            foreach ($element->getRows() as $row) {
                $cells = [];
                foreach ($row->getCells() as $cell) {
                    $cells[] = trim(implode(' ', array_map(fn ($e) => $this->elementText($e), $cell->getElements())));
                }
                $rows[] = implode("\t", $cells);
            }

            return implode("\n", $rows);
        }
        if ($element instanceof AbstractContainer) {
            return implode('', array_map(fn ($e) => $this->elementText($e), $element->getElements()));
        }

        return method_exists($element, 'getText') && is_string($element->getText()) ? $element->getText() : '';
    }

    private function readPdf(string $path): string
    {
        try {
            return (new PdfParser)->parseFile($path)->getText();
        } catch (\Throwable) {
            throw new RuntimeException('This PDF could not be read. If it is a scanned page, upload it as a .jpg or .png image instead.');
        }
    }
}
