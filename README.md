# Clinical Note Analysis System (CNAS)

> Software Engineering course project.
> CNAS is being rebuilt as a **Laravel 13** app on **XAMPP's MySQL (MariaDB)**, following our SRS, SDD v1.1 and the build plan.
> The old browser-only prototype is kept in [`prototype/`](prototype/README.md) as the reference for look and behaviour.

**Build status:** steps 0 (project setup) and 1 (accounts and roles) are done: sign-up with role, email verification, admin approval, 5-attempt lockout, password reset, idle timeout, a menu per role, user management and the audit log. Menu items for later steps are shown greyed out with their step number.

---

## 1. Set up your laptop (once)

Everyone uses the same tools so the code behaves the same on every laptop.

1. Install **XAMPP** with **PHP 8.5.13** in `C:\xampp`.
2. Add `C:\xampp\php` to your Windows **Path** user variable. Open a new Command Prompt and check:
   ```
   php -v
   ```
3. In `C:\xampp\php\php.ini`, turn on the zip extension: find `;extension=zip` and remove the `;`.
4. Install **Composer** and point it at `C:\xampp\php\php.exe`. Check with `composer -V`.
5. Install **Git** (or GitHub Desktop) and get access to the team repo.
6. Optional, only for testing OCR: install **Tesseract**. Without it, image uploads show "OCR is not available" and everything else works.

Node.js is **not** needed. The pages use plain CSS from `public/assets`.

## 2. Run the project

1. Start **MySQL** in the XAMPP Control Panel.
2. In phpMyAdmin (<http://localhost/phpmyadmin>), create an empty database called **`cnas`** with collation **`utf8mb4_unicode_ci`**.
3. Clone the repo, then in the project folder run:
   ```
   composer install
   ```
4. Copy `.env.example` to `.env`, then run:
   ```
   php artisan key:generate
   ```
   `.env` holds your own settings and never goes to GitHub. The defaults match XAMPP (user `root`, no password).
5. Build the tables:
   ```
   php artisan migrate --seed
   ```
6. Start the site and open <http://localhost:8000>:
   ```
   php artisan serve
   ```

### Demo accounts

`migrate --seed` loads these fictional accounts from the prototype. They all use the password `password123!` (demo only). The login page has buttons that fill in the first four; set `CNAS_SHOW_DEMO_ACCOUNTS=false` in `.env` to hide them.

| Role | Email | Status |
|---|---|---|
| Doctor | `sarah.mitchell@hospital.demo` | Active |
| Nurse | `james.rodriguez@hospital.demo` | Active |
| Admin | `admin@hospital.demo` | Active |
| Patient | `jordan.taylor@hospital.demo` | Active |
| Doctor | `emily.chen@hospital.demo` | Active |
| Nurse | `lisa.park@hospital.demo` | Active |
| Doctor | `michael.torres@hospital.demo` | Waiting for approval: try approving him as the Admin |
| Doctor | `robert.kim@hospital.demo` | Suspended: login is refused |

Users log in with their email (SRS FR-04).

After pulling teammates' changes, run `composer install` and `php artisan migrate` again.
To rebuild the database from zero: `php artisan migrate:fresh --seed`.

**Emails on a laptop** (verification, password reset) are not sent. Laravel writes them to `storage/logs/laravel.log`; open that file and copy the link.

### Run the tests

```
php artisan test
```

Tests use an in-memory SQLite database, so they never touch your `cnas` data.

---

## 3. Where things live

The project uses Laravel's standard layout.

| Folder | What lives there |
|---|---|
| `app/Models` | One Eloquent model per SDD table |
| `app/Analysis` | The SDD's analysis engine (step 3) |
| `app/Services` | DocumentReader, OcrService, ReportExporter, FhirMapper, AuditLogger, SettingsService |
| `app/Http/Controllers` | Controllers; `Auth/` comes from Breeze |
| `app/Http/Middleware` | EnsureRole, EnsureAccountActive, IdleTimeout, ApiKey (step 1 onwards) |
| `app/View/Components` | `AppLayout` and `GuestLayout`, the two page layouts |
| `database/migrations` | One file per table |
| `database/seeders` | Demo data from `prototype/assets/js/mock-data.js` (step 2) |
| `resources/views` | Blade templates: `layouts/`, `auth/`, `components/`, `profile/` |
| `public/assets` | The prototype's CSS and fonts, plus `css/sky.css`, the "sky glass" theme loaded last, which gives every page its look |
| `routes/web.php` | Every page address and who may open it |
| `storage/app/private` | Uploaded note files, out of reach of the browser |
| `tests/Feature`, `tests/Unit` | Automated tests |
| `prototype/` | The old HTML/JS prototype (reference only) |

### Writing a page

```blade
<x-app-layout title="My Clinical Notes" :styles="['analysis']">
    <div class="page-header">
        <div class="page-header-left"><h1>My Clinical Notes</h1></div>
    </div>
    ...
</x-app-layout>
```

- `title` shows in the browser tab and the top bar.
- `styles` adds extra CSS files from `public/assets/css` (without `.css`).
- Use the prototype's classes (`card`, `btn btn-primary`, `form-group`, `form-input`, `badge`, `alert`...). Open the matching page in `prototype/` to copy its markup; `sky.css` restyles them, so don't add colours or fonts of your own.
- Dashboard-style pages put cards in `<div class="dash-grid">` with `span-3` to `span-12` (12 columns). Give a page at most one `feature-card`, the blue card, for its main action.
- Icons: `<x-icon name="calendar" />`. The names are listed in `resources/views/components/icon.blade.php`; add new ones there. Don't use emoji as icons.
- Write headings and buttons in sentence case ("Create an account", not "Create An Account").
- Pages before login use `<x-guest-layout title="..." heading="..." subheading="...">`.

### Rules for the team

- Controllers stay short: read the request, call a model, analysis class or service, return a page.
- Each build step is done on its own branch and merged by pull request after a teammate reviews it.
- All patients and notes are fictional. Never enter real patient data.

## 4. Fonts

The fonts in `public/assets/fonts` are bundled, so no internet is needed: **Atkinson Hyperlegible** for all text, chosen for legibility. **Source Serif 4** is only used by the old prototype. Both use the SIL Open Font License (licence files are next to the fonts).
