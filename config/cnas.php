<?php

/*
 * CNAS settings defaults (replaces the SDD's config.php).
 */
return [

    // Show the demo-account buttons on the login page.
    // Keep true for the course demo; set false for a real deployment.
    'show_demo_accounts' => (bool) env('CNAS_SHOW_DEMO_ACCOUNTS', false),

    // Defaults for values the Admin can change on the Settings page (FR-10).
    // A row with the same key in the system_settings table overrides them.
    'settings' => [
        'session_timeout_min' => 15,   // FR-06: idle minutes before logout
    ],

];
