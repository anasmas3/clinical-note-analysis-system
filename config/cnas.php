<?php

/*
 * CNAS settings defaults (replaces the SDD's config.php).
 * Values admins change at run time will live in the system_settings table (step 4).
 */
return [

    // Show the demo-account buttons on the login page.
    // Keep true for the course demo; set false for a real deployment.
    'show_demo_accounts' => (bool) env('CNAS_SHOW_DEMO_ACCOUNTS', false),

];
