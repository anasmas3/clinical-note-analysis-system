<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

/**
 * SDD 5.2: reads an uploaded file as plain text. Picks the reader by the real
 * MIME type (finfo): PhpWord for .docx, smalot/pdfparser for .pdf, a plain read for .txt.
 * Images go to OcrService instead.
 */
class DocumentReader
{
    public function read(UploadedFile $file): string
    {
        throw new \LogicException(__METHOD__.' is built in step 3.');
    }
}
