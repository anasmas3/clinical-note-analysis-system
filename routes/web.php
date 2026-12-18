<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\FhirController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\FindingController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\PatientAccountController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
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

    // Doctors and Nurses: patients, notes, ratings and search (FR-13 to FR-30, FR-34, FR-36, FR-37)
    Route::middleware('role:doctor,nurse')->group(function () {
        Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
        Route::get('/patients/create', [PatientController::class, 'create'])->name('patients.create');
        Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
        Route::get('/patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
        Route::get('/patients/{patient}/summary.pdf', [ReportController::class, 'patientSummary'])->name('patients.summary');   // FR-39
        Route::get('/patients/{patient}/edit', [PatientController::class, 'edit'])->name('patients.edit');
        Route::patch('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
        Route::post('/patients/{patient}/allergies', [PatientController::class, 'addAllergy'])->name('patients.allergies.store');
        Route::delete('/patients/{patient}/allergies/{allergy}', [PatientController::class, 'removeAllergy'])
            ->scopeBindings()->name('patients.allergies.destroy');

        Route::get('/notes/new', [NoteController::class, 'create'])->name('notes.create');                 // FR-14 to FR-16
        Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
        Route::get('/notes/{note}/ocr', [NoteController::class, 'ocr'])->name('notes.ocr');                 // FR-16
        Route::post('/notes/{note}/ocr', [NoteController::class, 'confirmOcr'])->name('notes.ocr.confirm');
        Route::get('/notes/{note}/edit', [NoteController::class, 'edit'])->name('notes.edit');              // FR-18
        Route::patch('/notes/{note}', [NoteController::class, 'update'])->name('notes.update');
        Route::get('/notes/{note}/review', [NoteController::class, 'review'])->name('notes.review');        // FR-30
        Route::post('/notes/{note}/retry', [NoteController::class, 'retry'])->name('notes.retry');          // FR-19
        Route::post('/notes/{note}/rating', [FeedbackController::class, 'rate'])->name('notes.rate');        // FR-34
        Route::get('/notes/{note}/files/{file}', [NoteController::class, 'download'])
            ->scopeBindings()->name('notes.files.download');                                                 // FR-17

        Route::get('/search', SearchController::class)->name('search');                                     // FR-36

        // Discussion forum: doctors and nurses write (FR-42 to FR-44)
        Route::get('/forum/new', [ForumController::class, 'create'])->name('forum.create');
        Route::post('/forum', [ForumController::class, 'store'])->name('forum.store');
        Route::patch('/forum/{thread}', [ForumController::class, 'update'])->whereNumber('thread')->name('forum.update');
        Route::delete('/forum/{thread}', [ForumController::class, 'destroy'])->whereNumber('thread')->name('forum.destroy');
        Route::post('/forum/{thread}/posts', [ForumController::class, 'reply'])->whereNumber('thread')->name('forum.reply');
        Route::post('/forum/{thread}/report', [ForumController::class, 'reportThread'])->whereNumber('thread')->name('forum.report');
        Route::patch('/forum/posts/{post}', [ForumController::class, 'updatePost'])->name('forum.posts.update');
        Route::delete('/forum/posts/{post}', [ForumController::class, 'destroyPost'])->name('forum.posts.destroy');
        Route::post('/forum/posts/{post}/report', [ForumController::class, 'reportPost'])->name('forum.posts.report');
    });

    // Doctors only: check the findings and handle alerts (FR-31, FR-32)
    Route::middleware('role:doctor')->group(function () {
        Route::post('/notes/{note}/review', [NoteController::class, 'saveReview'])->name('notes.review.save');
        Route::post('/notes/{note}/findings', [FindingController::class, 'store'])->name('findings.store');
        Route::post('/findings/{finding}/confirm', [FindingController::class, 'confirm'])->name('findings.confirm');
        Route::patch('/findings/{finding}', [FindingController::class, 'update'])->name('findings.update');
        Route::delete('/findings/{finding}', [FindingController::class, 'destroy'])->name('findings.destroy');

        Route::get('/alerts', [AnalysisController::class, 'alerts'])->name('alerts.index');
        Route::post('/alerts/{alert}/acknowledge', [AnalysisController::class, 'acknowledge'])->name('alerts.acknowledge');

        Route::post('/notes/{note}/observations', [FeedbackController::class, 'observe'])->name('observations.store');   // FR-33
        Route::delete('/observations/{observation}', [FeedbackController::class, 'destroyObservation'])->name('observations.destroy');
    });

    // Doctors and Admins: reports (FR-38, FR-39)
    Route::middleware('role:doctor,admin')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/{format}', [ReportController::class, 'export'])->whereIn('format', ['pdf', 'csv', 'xlsx'])->name('reports.export');
    });

    // Admin only

    // The admin reads the forum to moderate it (SDD screen 12)
    Route::middleware('role:doctor,nurse,admin')->group(function () {
        Route::get('/forum', [ForumController::class, 'index'])->name('forum.index');
        Route::get('/forum/{thread}', [ForumController::class, 'show'])->whereNumber('thread')->name('forum.show');
    });

    // Mock EHR, simulated (SDD screen 13, FR-41): the admin reads, doctors also import
    Route::middleware('role:doctor,admin')->group(function () {
        Route::get('/mock-ehr', [FhirController::class, 'page'])->name('mock-ehr');
    });
    Route::post('/mock-ehr/import', [FhirController::class, 'importFromPage'])->middleware('role:doctor')->name('mock-ehr.import');

    // Appointments (SDD screen 22): a doctor manages their own, the admin everyone's (FR-50 to FR-52)
    Route::middleware('role:doctor,admin')->group(function () {
        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/appointments/new', [AppointmentController::class, 'create'])->name('appointments.create');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
        Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
        Route::post('/appointments/{appointment}/status', [AppointmentController::class, 'setStatus'])->name('appointments.status');

        // Linking a patient's account to their record after the ID card check (FR-47)
        Route::get('/patient-accounts', [PatientAccountController::class, 'index'])->name('patient-accounts.index');
        Route::get('/patient-accounts/{user}/link', [PatientAccountController::class, 'linkForm'])->name('patient-accounts.link');
        Route::post('/patient-accounts/{user}/link', [PatientAccountController::class, 'link'])->name('patient-accounts.link.store');
    });

    // A doctor's weekly hours (FR-48)
    Route::middleware('role:doctor')->group(function () {
        Route::get('/schedule', [AppointmentController::class, 'schedule'])->name('schedule');
        Route::put('/schedule', [AppointmentController::class, 'saveSchedule'])->name('schedule.update');
    });

    // Patient portal (SDD screen 23, FR-49, FR-51, FR-54)
    Route::middleware('role:patient')->prefix('portal')->name('portal.')->group(function () {
        Route::get('/book', [PortalController::class, 'book'])->name('book');
        Route::post('/book', [PortalController::class, 'storeBooking'])->name('book.store');
        Route::get('/appointments', [PortalController::class, 'appointments'])->name('appointments');
        Route::post('/appointments/{appointment}/cancel', [PortalController::class, 'cancel'])->whereNumber('appointment')->name('appointments.cancel');
        Route::get('/records', [PortalController::class, 'records'])->name('records');
        Route::get('/records/summary.pdf', [PortalController::class, 'recordsPdf'])->name('records.pdf');
    });
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users.index');               // FR-08
        Route::post('/users/{user}/approve', [AdminController::class, 'approve'])->name('users.approve');
        Route::delete('/users/{user}', [AdminController::class, 'reject'])->name('users.reject');
        Route::post('/users/{user}/suspend', [AdminController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/reactivate', [AdminController::class, 'reactivate'])->name('users.reactivate');
        Route::patch('/users/{user}/role', [AdminController::class, 'changeRole'])->name('users.role');

        Route::get('/notes', [AdminController::class, 'notes'])->name('notes.index');                  // FR-09
        Route::post('/notes/{note}/retry', [AdminController::class, 'retryNote'])->name('notes.retry');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');                // FR-10
        Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::get('/analytics', [AdminController::class, 'analytics'])->name('analytics');             // FR-11

        Route::get('/feedback', [FeedbackController::class, 'review'])->name('feedback');               // FR-35
        Route::post('/feedback/dictionary', [FeedbackController::class, 'addToDictionary'])->name('feedback.dictionary');

        Route::get('/dictionary', [AdminController::class, 'dictionary'])->name('dictionary');          // SDD screen 19
        Route::post('/dictionary', [AdminController::class, 'addTerm'])->name('dictionary.store');
        Route::patch('/dictionary/{term}', [AdminController::class, 'updateTerm'])->name('dictionary.update');
        Route::post('/dictionary/{term}/synonyms', [AdminController::class, 'addSynonym'])->name('dictionary.synonyms.store');
        Route::delete('/dictionary/synonyms/{synonym}', [AdminController::class, 'removeSynonym'])->name('dictionary.synonyms.destroy');

        Route::get('/moderation', [ForumController::class, 'moderation'])->name('moderation');            // FR-45
        Route::post('/moderation/posts/{post}/toggle', [ForumController::class, 'togglePost'])->name('moderation.posts.toggle');
        Route::delete('/moderation/posts/{post}', [ForumController::class, 'moderateDeletePost'])->name('moderation.posts.destroy');
        Route::post('/moderation/threads/{thread}/status', [ForumController::class, 'setThreadStatus'])->name('moderation.threads.status');
        Route::delete('/moderation/threads/{thread}', [ForumController::class, 'moderateDeleteThread'])->name('moderation.threads.destroy');
        Route::post('/moderation/users/{user}/suspend', [ForumController::class, 'suspendAuthor'])->name('moderation.users.suspend');
        Route::post('/moderation/reports/{report}/resolve', [ForumController::class, 'resolve'])->name('moderation.reports.resolve');

        Route::get('/audit-log', [AdminController::class, 'auditLog'])->name('audit-log');            // FR-12
    });
});

require __DIR__.'/auth.php';
