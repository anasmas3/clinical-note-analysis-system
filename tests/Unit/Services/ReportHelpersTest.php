<?php

namespace Tests\Unit\Services;

use App\Models\SystemSetting;
use App\Models\VitalSign;
use App\Services\ReportBuilder;
use App\Services\ReportExporter;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportHelpersTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_cells_that_look_like_formulas_are_made_harmless(): void
    {
        $csv = (new ReportExporter)->toCsv([
            'title' => 'Test', 'filters' => 'All.', 'columns' => ['Name', 'Change'],
            'rows' => [['=HYPERLINK("http://x")', '-3.5'], ['@SUM(A1)', '+1.0']],
        ]);

        $this->assertStringContainsString("\"'=HYPERLINK(\"\"http://x\"\")\",-3.5", $csv);
        $this->assertStringContainsString("'@SUM(A1),+1.0", $csv, 'numbers keep their sign');
    }

    public function test_vital_signs_become_numbers_for_averages(): void
    {
        $this->assertSame(['Systolic BP (mmHg)' => 165.0, 'Diastolic BP (mmHg)' => 100.0], ReportBuilder::measuresOf(new VitalSign(['type' => 'bp', 'value' => '165/100', 'unit' => 'mmHg'])));
        $this->assertSame(['Temperature (°C)' => 38.2], ReportBuilder::measuresOf(new VitalSign(['type' => 'temp', 'value' => '100.8', 'unit' => '°F'])));
        $this->assertSame('65+', ReportBuilder::ageGroup(80));
        $this->assertSame('0-17', ReportBuilder::ageGroup(4));
    }

    public function test_the_allowed_file_types_sentence(): void
    {
        $settings = new SettingsService;
        $this->assertSame('a .txt, .docx or .pdf file, or a .jpg or .png scan', $settings->fileTypesSentence());

        SystemSetting::create(['setting_key' => 'allowed_file_types', 'setting_value' => 'png,pdf,exe']);
        $settings->forget();
        $this->assertSame(['pdf', 'png'], $settings->allowedFileTypes(), 'unknown types are ignored');
        $this->assertSame('a .pdf file, or a .png scan', $settings->fileTypesSentence());
    }
}
