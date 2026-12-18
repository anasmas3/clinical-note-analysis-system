# Clinical Note Analysis System (CNAS)

> Software Engineering course project.
> CNAS is being rebuilt as a **Laravel 13** app on **XAMPP's MySQL (MariaDB)**, following our SRS, SDD v1.1 and the build plan.
> The old browser-only prototype is kept in [`prototype/`](prototype/README.md) as the reference for look and behaviour.

**Build status:** steps 0 to 6 are done: setup, accounts and roles, the shared base, notes and analysis, feedback and admin pages, the mock EHR and forum, and the patient features. Step 7 (test and deploy) is next.

---

## 1. Set up your laptop (once)

Everyone uses the same tools so the code behaves the same on every laptop.

1. Install **XAMPP** with **PHP 8.5.13** in `C:\xampp`.
2. Add `C:\xampp\php` to your Windows **Path** user variable. Open a new Command Prompt and check:
   ```
   php -v
   ```
3. In `C:\xampp\php\php.ini`, turn on two extensions: find `;extension=zip` and `;extension=gd` and remove the `;` from each. Zip reads Word files; gd is needed for the Excel export of reports. If `php artisan serve` is already running, stop it and start it again afterwards.
4. Install **Composer** and point it at `C:\xampp\php\php.exe`. Check with `composer -V`.
5. Install **Git** (or GitHub Desktop) and get access to the team repo.
6. Optional, only for reading scanned notes: install **Tesseract OCR** (the Windows installer from UB Mannheim, with English). If `tesseract --version` doesn't work in a new Command Prompt, set its full path in `.env`:
   ```
   CNAS_TESSERACT_PATH="C:/Program Files/Tesseract-OCR/tesseract.exe"
   ```
   Without Tesseract, image uploads show "OCR is not available" and everything else works.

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

### Demo data

`migrate --seed` also loads fictional demo data (NFR-09). Every seeder can run again without making duplicates.

| Data | Where it comes from |
|---|---|
| 7 patients with allergies | The prototype's patient refs. The MRN is the ref without "PT-20" and the dash: PT-2024-0891 is MRN `240891`. None is linked to an account: link Jordan Taylor on Patient accounts to try linking (FR-47). |
| 6 clinical notes | The prototype's sample notes, in `database/seeders/data/notes`. The seeder runs the real analysis engine on each one, so their findings, vital signs and alerts come from the text. |
| About 90 dictionary terms with abbreviations | The terms in the demo notes and the SDD's worked example, with ICD-10 codes. "Salbutamol" and "Panadol" are left out on purpose for the "Add to dictionary" demo (step 4). |
| 19 settings | `config/cnas.php`: session timeout, upload size, allowed file types, OCR, alert thresholds. The admin changes them on System settings. |
| 4 analysis ratings | The prototype's feedback, from Dr. Mitchell, Dr. Chen and Nurse Rodriguez. The low one names Salbutamol and Panadol. |
| 5 forum threads | The prototype's forum |
| Working hours | Each active doctor, Sunday to Thursday 10:00–14:00, 20-minute slots. Doctors change theirs on My schedule. |
| Appointments | None: the prototype has none. Book one as Jordan Taylor, or as a doctor with "Book for a patient". |
| "Mock EHR" API client | Its key is `CNAS_DEMO_API_KEY` in `.env` (default `cnas-demo-ehr-key`). Only a hash is stored. |

### Try the FHIR API

The simulated EHR API (FR-40) answers under `/api/fhir` and needs the demo key in the `X-API-Key` header. With `php artisan serve` running:

```
curl -H "X-API-Key: cnas-demo-ehr-key" http://127.0.0.1:8000/api/fhir/Patient/240891
curl -H "X-API-Key: cnas-demo-ehr-key" "http://127.0.0.1:8000/api/fhir/Condition?patient=240891"
```

`MedicationStatement` and `Observation` work the same way, and `POST /api/fhir/Bundle` imports a bundle. The **Mock EHR** page shows the same data without a key, and has a sample bundle to import. Everything is simulated: nothing is sent to a real hospital system.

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
| `app/Analysis` | The SDD's analysis engine (step 3). It reads the dictionary again before every note, so a word added on Feedback review or Dictionary is found in the next note analysed. |
| `app/Services` | AuditLogger, SettingsService, DocumentReader, OcrService, MlEntityClient, DictionaryService, AnalyticsService, ReportBuilder and ReportExporter (PDF with dompdf, CSV, Excel with PhpSpreadsheet). FhirMapper (FHIR R4 to and from CNAS tables). AppointmentService (free times, booking, cancelling) and PatientRecordService (what a patient sees in the portal). |
| `app/Http/Controllers` | Controllers; `Auth/` comes from Breeze, `Api/FhirController` serves the FHIR API and the Mock EHR page, `AppointmentController` the staff appointments and schedule, `PatientAccountController` account linking, and `PortalController` the patient portal |
| `app/Http/Middleware` | EnsureRole, EnsureAccountActive, IdleTimeout, and ApiKey for the FHIR API |
| `app/View/Components` | `AppLayout` and `GuestLayout`, the two page layouts |
| `database/migrations` | One file per table |
| `database/seeders` | Demo data from `prototype/assets/js/mock-data.js` |
| `resources/views` | Blade templates: `layouts/`, `auth/`, `components/`, `profile/` |
| `public/assets` | The prototype's CSS and fonts, plus `css/sky.css`, the "sky glass" theme loaded last, which gives every page its look |
| `routes/web.php`, `routes/api.php` | Every page address and who may open it; the FHIR API |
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
