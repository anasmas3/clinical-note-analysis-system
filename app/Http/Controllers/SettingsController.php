<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * System settings (SDD screen 16, FR-10). Defaults live in config/cnas.php; a
 * saved value goes to system_settings, and each change is written to the audit log.
 */
class SettingsController extends Controller
{
    /** The page's groups, in order, with each setting's label and validation rules. */
    public const GROUPS = [
        'Sessions' => [
            'session_timeout_min' => ['Idle timeout (minutes)', ['required', 'integer', 'between:5,120']],
        ],
        'Uploads and OCR' => [
            'max_upload_mb' => ['Largest upload (MB)', ['required', 'integer', 'between:1,40']],
            'allowed_file_types' => ['Allowed file types', ['required', 'array', 'min:1']],
            'ocr_enabled' => ['Read scanned images with OCR', ['boolean']],
            'ocr_review_threshold' => ['Flag OCR text below this confidence (%)', ['required', 'integer', 'between:0,100']],
        ],
        'Optional ML step' => [
            'ml_enabled' => ['Use the scispaCy service', ['boolean']],
            'ml_url' => ['Service address', ['required', 'url:http,https', 'max:255']],
        ],
        'Alert thresholds' => [
            'bp_systolic_high' => ['High systolic BP (mmHg)', ['required', 'integer', 'between:90,250']],
            'bp_diastolic_high' => ['High diastolic BP (mmHg)', ['required', 'integer', 'between:50,150']],
            'bp_systolic_crisis' => ['Crisis systolic BP (mmHg)', ['required', 'integer', 'between:90,300']],
            'bp_diastolic_crisis' => ['Crisis diastolic BP (mmHg)', ['required', 'integer', 'between:50,200']],
            'spo2_low' => ['Low oxygen saturation (%)', ['required', 'integer', 'between:50,100']],
            'temp_fever_c' => ['Fever from (°C)', ['required', 'numeric', 'between:36,42']],
            'hr_low' => ['Low heart rate (bpm)', ['required', 'integer', 'between:20,100']],
            'hr_high' => ['High heart rate (bpm)', ['required', 'integer', 'between:60,250']],
            'rr_low' => ['Low respiratory rate (/min)', ['required', 'integer', 'between:4,30']],
            'rr_high' => ['High respiratory rate (/min)', ['required', 'integer', 'between:10,60']],
            'glucose_low' => ['Low blood glucose (mg/dL)', ['required', 'integer', 'between:20,150']],
            'glucose_high' => ['High blood glucose (mg/dL)', ['required', 'integer', 'between:100,600']],
        ],
    ];

    /** Pairs where the first must be below the second. */
    private const ORDERED = [
        ['bp_systolic_high', 'bp_systolic_crisis'], ['bp_diastolic_high', 'bp_diastolic_crisis'],
        ['hr_low', 'hr_high'], ['rr_low', 'rr_high'], ['glucose_low', 'glucose_high'],
    ];

    public function __construct(private SettingsService $settings, private AuditLogger $audit) {}

    public function edit(): View
    {
        return view('admin.settings', [
            'groups' => self::GROUPS,
            'values' => collect(self::GROUPS)->collapse()->keys()->mapWithKeys(fn ($key) => [$key => $this->settings->get($key)]),
            'rows' => SystemSetting::with('updater')->get()->keyBy('setting_key'),
            'fileTypes' => SettingsService::FILE_TYPES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = collect(self::GROUPS)->collapse()->map(fn ($setting) => $setting[1])->all();
        $rules['allowed_file_types.*'] = ['in:'.implode(',', SettingsService::FILE_TYPES)];
        $labels = collect(self::GROUPS)->collapse()->map(fn ($setting) => $setting[0])->all();

        $request->merge(['ocr_enabled' => $request->boolean('ocr_enabled'), 'ml_enabled' => $request->boolean('ml_enabled')]);
        $data = validator($request->all(), $rules, [
            'allowed_file_types.required' => 'Allow at least one file type.',
            'allowed_file_types.min' => 'Allow at least one file type.',
        ], $labels + ['allowed_file_types.*' => 'file type'])->after(function (Validator $v) use ($request, $labels) {
            foreach (self::ORDERED as [$low, $high]) {
                if (is_numeric($request->input($low)) && is_numeric($request->input($high)) && $request->input($low) >= $request->input($high)) {
                    $v->errors()->add($low, "\"{$labels[$low]}\" must be below \"{$labels[$high]}\".");
                }
            }
            $host = parse_url((string) $request->input('ml_url'), PHP_URL_HOST);
            if ($host && ! in_array($host, ['127.0.0.1', 'localhost', '[::1]'], true)) {
                $v->errors()->add('ml_url', 'The ML service must run on this machine (127.0.0.1 or localhost), so notes never leave the server (NFR-12).');
            }
        })->validate();
        $data['allowed_file_types'] = implode(',', array_values(array_intersect(SettingsService::FILE_TYPES, $data['allowed_file_types'])));
        $data['ocr_enabled'] = (int) $data['ocr_enabled'];
        $data['ml_enabled'] = (int) $data['ml_enabled'];

        $changed = [];
        foreach ($data as $key => $value) {
            if ((string) $this->settings->get($key) === (string) $value) {
                continue;
            }
            SystemSetting::updateOrCreate(['setting_key' => $key], [
                'setting_value' => (string) $value,
                'description' => config("cnas.settings.$key.description"),
                'updated_by' => $request->user()->id,
            ]);
            $this->audit->log('setting:'.$key);   // FR-10: every change is logged
            $changed[] = $labels[$key];
        }

        $this->settings->forget();

        return redirect()->route('admin.settings')->with('status', $changed
            ? 'Saved. Changed: '.implode(', ', $changed).'.'
            : 'Nothing changed.');
    }
}
