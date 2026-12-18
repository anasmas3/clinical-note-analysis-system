<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
 * Every CNAS page and who may open it (FR-07, SDD 7.2).
 *
 * Middleware on logged-in pages, in order:
 *   auth     - must be logged in
 *   verified - email verified (FR-02)
 *   active   - account active: not waiting for approval, not suspended (FR-03, FR-08)
 *   role:... - only these roles (FR-07)
 * The idle timeout (FR-06) runs on every request, see bootstrap/app.php.
 */

Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : view('welcome');
})->name('home');

Route::middleware(['auth', 'verified', 'active'])->group(function () {
    // Dashboard: content depends on the role
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Admin only
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users.index');               // FR-08
        Route::post('/users/{user}/approve', [AdminController::class, 'approve'])->name('users.approve');
        Route::delete('/users/{user}', [AdminController::class, 'reject'])->name('users.reject');
        Route::post('/users/{user}/suspend', [AdminController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/reactivate', [AdminController::class, 'reactivate'])->name('users.reactivate');
        Route::patch('/users/{user}/role', [AdminController::class, 'changeRole'])->name('users.role');

        Route::get('/audit-log', [AdminController::class, 'auditLog'])->name('audit-log');            // FR-12
    });
});

require __DIR__.'/auth.php';
