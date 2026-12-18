<?php

/*
 * CNAS settings defaults (replaces the SDD's config.php).
 */
return [

    // Show the demo-account buttons on the login page.
    // Keep true for the course demo; set false for a real deployment.
    'show_demo_accounts' => (bool) env('CNAS_SHOW_DEMO_ACCOUNTS', false),

    // Key the demo "Mock EHR" client sends in the X-API-Key header (step 5).
    // Only its SHA-256 hash is stored in api_clients. Change it outside the course demo.
    'demo_api_key' => env('CNAS_DEMO_API_KEY', 'cnas-demo-ehr-key'),

    // The Tesseract OCR program (SDD 5.2). "tesseract" works when it is on the PATH;
    // on Windows it is usually C:\Program Files\Tesseract-OCR\tesseract.exe.
    'tesseract_path' => env('CNAS_TESSERACT_PATH', 'tesseract'),

    /*
     * Values the Admin can change on the Settings page (FR-10). A row with the same
     * key in system_settings overrides the default here; SettingsSeeder writes them.
     * The alert thresholds (SDD 5.3) are for the course demonstration only and are
     * not clinical guidance.
     */
    'settings' => [
        'session_timeout_min' => ['default' => 15, 'description' => 'Minutes without activity before a user is logged out (FR-06).'],
        'max_upload_mb' => ['default' => 25, 'description' => 'Largest note file that can be uploaded, in MB.'],
        'allowed_file_types' => ['default' => 'txt,docx,pdf,jpg,jpeg,png', 'description' => 'File types that can be uploaded as notes, separated by commas.'],
        'ocr_enabled' => ['default' => 1, 'description' => 'Read scanned images with Tesseract OCR (1 = on, 0 = off).'],
        'ocr_review_threshold' => ['default' => 80, 'description' => 'OCR confidence (%) below which a note is flagged for checking.'],
        'ml_enabled' => ['default' => 0, 'description' => 'Use the optional scispaCy service (1 = on, 0 = off).'],
        'ml_url' => ['default' => 'http://127.0.0.1:5000/entities', 'description' => 'Address of the scispaCy service. Must stay on this machine (NFR-12).'],
        'bp_systolic_high' => ['default' => 140, 'description' => 'Systolic blood pressure (mmHg) that raises a medium alert.'],
        'bp_diastolic_high' => ['default' => 90, 'description' => 'Diastolic blood pressure (mmHg) that raises a medium alert.'],
        'bp_systolic_crisis' => ['default' => 180, 'description' => 'Systolic blood pressure (mmHg) that raises a high alert.'],
        'bp_diastolic_crisis' => ['default' => 120, 'description' => 'Diastolic blood pressure (mmHg) that raises a high alert.'],
        'spo2_low' => ['default' => 92, 'description' => 'Oxygen saturation (%) below which a high alert is raised.'],
        'temp_fever_c' => ['default' => 38.0, 'description' => 'Temperature (°C) at or above which a fever alert is raised.'],
        'hr_low' => ['default' => 50, 'description' => 'Heart rate (bpm) below which an alert is raised.'],
        'hr_high' => ['default' => 120, 'description' => 'Heart rate (bpm) above which an alert is raised.'],
        'rr_low' => ['default' => 10, 'description' => 'Respiratory rate (/min) below which it is marked abnormal.'],
        'rr_high' => ['default' => 24, 'description' => 'Respiratory rate (/min) above which it is marked abnormal.'],
        'glucose_low' => ['default' => 70, 'description' => 'Blood glucose (mg/dL) below which it is marked abnormal.'],
        'glucose_high' => ['default' => 180, 'description' => 'Blood glucose (mg/dL) above which it is marked abnormal.'],
    ],

];
