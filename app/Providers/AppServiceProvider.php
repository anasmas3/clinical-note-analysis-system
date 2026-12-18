<?php

namespace App\Providers;

use App\Analysis\Dictionary;
use App\Models\ClinicalNote;
use App\Models\ExtractedEntity;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One SettingsService per request, so settings are read from the database once.
        $this->app->scoped(SettingsService::class);

        // The medical dictionary is loaded once per request (SDD 5.2).
        $this->app->scoped(Dictionary::class);
    }

    public function boot(): void
    {
        // FR-01: at least 8 characters with letters and digits. Used by sign-up,
        // password reset and change password.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Route names follow the SDD (/notes/{note}, /findings/{finding}); the tables are clinical_notes and extracted_entities.
        Route::model('note', ClinicalNote::class);
        Route::model('finding', ExtractedEntity::class);
    }
}
