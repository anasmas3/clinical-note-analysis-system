<?php

namespace App\Providers;

use App\Services\SettingsService;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One SettingsService per request, so settings are read from the database once.
        $this->app->scoped(SettingsService::class);
    }

    public function boot(): void
    {
        // FR-01: at least 8 characters with letters and digits. Used by sign-up,
        // password reset and change password.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
