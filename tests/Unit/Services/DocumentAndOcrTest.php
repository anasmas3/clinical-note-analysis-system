<?php

namespace Tests\Unit\Services;

use App\Services\DocumentReader;
use App\Services\OcrService;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

/** FR-15, FR-16: reading text out of uploaded files and OCR output. */
class DocumentAndOcrTest extends TestCase
{
    public function test_text_files_are_read_with_their_line_breaks(): void
    {
        $file = UploadedFile::fake()->createWithContent('note.txt', "\xEF\xBB\xBFHPI: cough\r\nPLAN: rest");

        $this->assertSame("HPI: cough\nPLAN: rest", (new DocumentReader)->read($file));
    }

    public function test_word_files_are_read(): void
    {
        $word = new PhpWord;
        $section = $word->addSection();
        $section->addText('HPI: chest pain for 2 days.');
        $section->addText('PLAN: aspirin 81 mg daily.');
        $path = tempnam(sys_get_temp_dir(), 'cnas').'.docx';
        IOFactory::createWriter($word, 'Word2007')->save($path);

        $text = (new DocumentReader)->read(new UploadedFile($path, 'note.docx', null, null, true));

        $this->assertStringContainsString('HPI: chest pain for 2 days.', $text);
        $this->assertStringContainsString('PLAN: aspirin 81 mg daily.', $text);
    }

    public function test_an_empty_file_gives_a_clear_message(): void
    {
        $this->expectExceptionMessage('No text was found in this file.');

        (new DocumentReader)->read(UploadedFile::fake()->createWithContent('empty.txt', "  \n "));
    }

    public function test_ocr_output_is_rebuilt_into_lines_with_the_average_confidence(): void
    {
        $tsv = "level\tpage_num\tblock_num\tpar_num\tline_num\tword_num\tleft\ttop\twidth\theight\tconf\ttext\n"
            ."1\t1\t0\t0\t0\t0\t0\t0\t100\t100\t-1\t\n"
            ."5\t1\t1\t1\t1\t1\t0\t0\t10\t10\t96\tChest\n"
            ."5\t1\t1\t1\t1\t2\t0\t0\t10\t10\t90\tpain\n"
            ."5\t1\t1\t1\t2\t1\t0\t0\t10\t10\t84\tBP\n";

        $this->assertSame(['text' => "Chest pain\nBP", 'confidence' => 90.0], OcrService::parseTsv($tsv));
    }
}
