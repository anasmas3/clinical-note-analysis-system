# Clinical Note Analysis System (CNAS) — Phase 1 Frontend Prototype

> **Academic Coursework:** Software Engineering University Project  
> **Phase 1 Scope:** Frontend Demonstration Prototype (HTML5, CSS3, Vanilla JavaScript)  
> **Phase 2 Scope (Future):** PHP REST Backend, Relational Database, and NLP Service Integration

---

## 1. Project Overview & SRS Alignment

The **Clinical Note Analysis System (CNAS)** is an educational healthcare application designed according to the university Software Requirements Specification (SRS). The system assists healthcare professionals in organizing, reviewing, and analyzing unstructured clinical encounter documentation using Natural Language Processing (NLP).

### Core SRS Capabilities Modeled in Phase 1:
- **Role-Based Access Control (RBAC):** Distinct interfaces, navigation menus, and permissions for **Healthcare Providers**, **Clinical Staff**, and **System Administrators**.
- **Clinical Encounter Upload & Management:** Ingestion of text and document files (TXT, DOCX, PDF, JPG, PNG) up to 25 MB, drag-and-drop, bulk uploads (up to 50 files), client-side file reading, and automated OCR threshold review tagging (`<80%`).
- **Interactive Clinical Analysis Workspace (Highest Priority):**
  - **Split-Panel Layout:** Original encounter text on the left, structured extracted clinical results on the right.
  - **Clinical Summary:** Chief complaint, key findings, explicit diagnoses, explicit medications, and treatment plan.
  - **Extracted Clinical Entities:** Diagnoses, medications (dose, route, frequency, duration), allergies, symptoms, laboratory values with reference ranges, procedures, social history, referrals, and follow-up orders.
  - **Clinical Context Scoping:** Linguistic negation (e.g., *"denies chest pain"*), clinical uncertainty/hedging (e.g., *"possible angina"*), historical vs. current status, and family history attribution (e.g., *"mother had breast cancer"*).
  - **Critical Safety Alerts:** Dedicated visual banner highlighting drug allergies, high-risk diagnoses, and potential contraindications.
  - **Bidirectional Source References:** Clicking source badges on extracted entities scrolls and highlights the matching phrase in the original note text.
  - **Clinician Review Workflow:** Accept, edit, reject entities, and attach clinical observations.
- **Analysis History & Audit Trails:** Searchable, filterable history of processed encounters with confidence scores and verification states.
- **Customizable Clinical Reporting:** Parameter-driven report builder (diagnosis trends, medication utilization, date filters), synthetic trend charts, template saving/reuse, real client-side CSV export, and sharing simulation.
- **EHR Interoperability Interface:** Standards demonstration for HL7 FHIR R4, HL7 v2, and SMART on FHIR / OAuth 2.0 with a synthetic FHIR R4 `Patient` resource JSON lookup.
- **Professional Clinical Discussion Forum:** Topic threads, reply stream, PHI privacy safeguards, 15-minute post-editing window simulation, and moderation flagging.
- **Clinician Feedback & Model Evaluation:** 1–5 star rating, utility assessment, correction logging, model comparison (v2.1 vs. v2.0 vs. v1.5), rollback simulation, and synthetic training dataset export.
- **Administrative Telemetry & Moderation:** User provisioning, provider medical license verification, metadata-only note inspection (preserving patient privacy), system settings (file limits, 15m session timeouts), and security audit logs.

---

## 2. Technology Stack & Design System

### Technology Constraints (Strict Phase 1 Compliance)
- **HTML5:** Semantic document structuring, ARIA accessibility attributes, modal dialogs, and native forms.
- **CSS3:** Custom properties (design tokens), Flexbox, CSS Grid layouts, subtle transitions, and print stylesheets. **Zero external CSS libraries or frameworks.**
- **Vanilla JavaScript (ES6+):** Pure browser JavaScript with zero external frameworks, build tools, package managers, or CDN script dependencies.
- **Local Storage:** Reversible browser storage for synthetic demo state persistence.

### Clinical Blue + Teal Design System
- **Dark Navy (`#173B65`):** Primary sidebar, headers, and branding accents.
- **Primary Blue (`#3478C5`):** Interactive actions, primary buttons, and link states.
- **Teal (`#16A6A1`):** Highlighting, badges, secondary actions, and accents.
- **Background (`#F5F8FC`):** Soft, accessible clinical page backdrop.
- **White (`#FFFFFF`):** Clean content cards, modals, and input fields.
- **Text Primary (`#253247`):** High-contrast typography meeting WCAG 2.1 AA standards.
- **Text Secondary (`#718096`):** Metadata, timestamps, and supplementary labels.
- **Borders (`#E3EAF2`):** Crisp structural dividers and table grids.

---

## 3. Mandatory Educational Disclaimer

> ### ⚠️ ACADEMIC DEMONSTRATION NOTICE
> **CNAS Phase 1 is an educational frontend prototype developed solely for university Software Engineering coursework evaluation.**  
> - It does **NOT** perform real medical natural language processing, real clinical diagnosis, medical decision support, or therapeutic treatment planning.  
> - It does **NOT** enforce cryptographically secure authentication, server-side authorization, or actual Electronic Health Record (EHR) synchronization.  
> - All patients (`PT-2024-0891`, `PT-2024-1234`, `PT-2025-0056`, etc.), clinical encounters, physician profiles, and test results are **entirely synthetic and fictional**.  
> - **Never enter real Protected Health Information (PHI) or identifiable patient data into this application.**  
> - This prototype does not claim HIPAA, GDPR, HITECH, or CE/FDA medical device regulatory compliance.

---

## 4. Project Directory Structure

The application is structured into clean, modular files with separation of concerns:

```
clinical-note-analysis-system/
├── index.html                  # Portal entrance with direct role access & overview
├── login.html                  # Login screen with demo account quick-fill & lockout
├── register.html               # Registration with 12+ char password meter & license ID
├── forgot-password.html        # 60-minute password reset link simulator
├── reset-password.html         # New password configuration screen
├── verify-email.html           # 24-hour verification token & provider approval notice
├── dashboard.html              # Provider & Staff clinical workspace dashboard
├── upload-note.html            # Drag-and-drop file upload & TXT reader (25MB limit)
├── notes.html                  # Clinical notes repository, search, & version history
├── analysis.html               # Split-panel analysis workspace & entity review
├── history.html                # Searchable audit history of processed notes
├── reports.html                # Report builder, synthetic charts, & client-side CSV export
├── ehr-integration.html        # HL7 FHIR R4 / HL7 v2 interoperability simulator
├── forum.html                  # Clinical discussion forum with PHI warning & replies
├── feedback.html               # Clinician extraction feedback & rating form
├── settings.html               # User preferences, session security, & profile info
├── help.html                   # Architectural guide, user manual, & disclaimer
├── admin-dashboard.html        # Administrative dashboard & ingestion telemetry
├── users.html                  # User account management & provider license approvals
├── admin-submissions.html      # Privacy-preserving metadata-only note registry
├── admin-settings.html         # System parameters (file limits, 15m session timeouts)
├── admin-feedback.html         # NLP model evaluation, precision/recall, & rollback
├── admin-moderation.html       # Community forum moderation queue
├── admin-audit-logs.html       # Security event log viewer
├── assets/
│   ├── css/
│   │   ├── base.css            # CSS reset, design tokens, typography, utilities
│   │   ├── layout.css          # App shell, sidebar, topbar, mobile drawer
│   │   ├── components.css      # Reusable buttons, cards, forms, tables, badges, modals
│   │   ├── responsive.css      # Breakpoints (1024px, 768px, 480px, print)
│   │   ├── analysis.css        # Split workspace, source text highlighter, alerts
│   │   └── auth.css            # Auth forms, password strength meter
│   └── js/
│       ├── mock-data.js        # Centralized synthetic data (users, notes, analyses)
│       ├── utils.js            # Formatting, toasts, modals, password strength, highlights
│       ├── services.js         # Abstracted frontend service layer (PHP-ready)
│       ├── navigation.js       # Dynamic role-based navigation & demo role switcher
│       ├── app.js              # Bootstrap initialization & inactivity timer simulation
│       ├── login.js            # Login validation & lockout simulation
│       ├── register.js         # 12+ char mixed password validator & license logic
│       ├── dashboard.js        # Dashboard statistics & activity feed
│       ├── upload-note.js      # File ingestion, 25MB validation, & TXT reader
│       ├── notes.js            # Note search, filters, modal details, & version history
│       ├── analysis.js         # Split workspace, bidirectional highlights, entity review
│       ├── history.js          # Historical encounter table & confidence filter
│       ├── reports.js          # Report builder, synthetic trend bars, & CSV export
│       ├── ehr.js              # FHIR R4 patient lookup & sync diagnostics
│       ├── forum.js            # Thread viewer, reply forms, PHI warnings, & reporting
│       ├── feedback.js         # 1-5 star rating, entity corrections, & review feed
│       ├── admin.js            # User management, approvals, settings, & rollback
│       └── settings.js         # Profile management & alert toggles
├── README.md                   # Complete architectural & operational documentation
└── .gitignore                  # Git configuration
```

---

## 5. User Roles and Demonstration Navigation

To facilitate university presentation and faculty evaluation, the application provides an interactive **Demo Role Switcher** dropdown in the top navigation bar of every authenticated screen. Switching roles immediately alters the navigation and permissions:

### 1. Healthcare Provider (`provider`)
- **Default Account:** Dr. Sarah Mitchell (`sarah.mitchell@hospital.demo`)
- **License ID:** `MD-2024-78901` (Internal Medicine)
- **Navigation:**
  - Dashboard (`dashboard.html`)
  - Upload / New Analysis (`upload-note.html`)
  - My Clinical Notes (`notes.html`)
  - Analysis Workspace (`analysis.html`)
  - Analysis History (`history.html`)
  - Custom Reports (`reports.html`)
  - Discussion Forum (`forum.html`)
  - EHR Integration (`ehr-integration.html`)
  - Model Feedback (`feedback.html`)
  - Settings (`settings.html`)
  - Help / About (`help.html`)
- **Special Capabilities:** Unrestricted clinical text inspection, bidirectional source highlight verification, entity status changes (Accept/Edit/Reject), clinical observation attachment, full report generation.

### 2. Clinical Staff (`staff`)
- **Default Account:** James Rodriguez, RN (`james.rodriguez@hospital.demo`)
- **Department:** Nursing & Clinical Support
- **Navigation:**
  - Dashboard (`dashboard.html`)
  - Upload / New Analysis (`upload-note.html`)
  - Assigned Notes (`notes.html`)
  - Analysis History (`history.html`)
  - Clinical Reports (Limited) (`reports.html`)
  - Discussion Forum (`forum.html`)
  - Submit Feedback (`feedback.html`)
  - Settings (`settings.html`)
  - Help / About (`help.html`)
- **Special Capabilities:** Triage note upload, OCR quality flagging, marking ambiguous entities for physician review, operational reporting.

### 3. Administrator (`admin`)
- **Default Account:** Alex Vance (`admin@hospital.demo`)
- **Department:** Health Informatics & IT
- **Navigation:**
  - Admin Dashboard (`admin-dashboard.html`)
  - User Management (`users.html`)
  - Note Submissions (Metadata View) (`admin-submissions.html`)
  - System Configuration (`admin-settings.html`)
  - Feedback & Model Review (`admin-feedback.html`)
  - Forum Moderation (`admin-moderation.html`)
  - Audit Logs (`admin-audit-logs.html`)
  - Settings (`settings.html`)
  - Help / About (`help.html`)
- **Special Capabilities & Privacy Rule (SRS §3.1.1.2):** User provisioning, medical license approvals (e.g. Dr. Michael Torres), user suspensions, system quota configuration, model rollback, forum post hiding/warnings, immutable security audit inspection. **By default, note narratives are hidden to preserve patient confidentiality.**

---

## 6. How to Run and Test the Prototype Locally

The project uses pure web standards and requires **no compilation, Node.js packages, build steps, or server installations**.

### Option A: Direct Browser Execution
1. Navigate to the project root directory:
   ```
   c:\Users\fares\OneDrive\Documents\soft project\clinical-note-analysis-system\
   ```
2. Double-click `index.html` or right-click and select **Open with Google Chrome / Microsoft Edge / Mozilla Firefox**.
3. The portal welcome screen will launch. Click any **"Enter as..."** button to explore immediately.

### Option B: Local Development Server (Recommended for Best Experience)
If you prefer running via a lightweight local server (such as Python's built-in HTTP server or VS Code Live Server):

```powershell
# Using Python 3 built-in HTTP server:
cd "c:\Users\fares\OneDrive\Documents\soft project\clinical-note-analysis-system"
python -m http.server 8000
```
Then navigate in your browser to: `http://localhost:8000/`

---

## 7. Recommended Demonstration Walkthrough

When presenting this project during a university Software Engineering evaluation, follow this sequence:

1. **Authentication & Security Compliance:**
   - Open `login.html`. Notice the demo credential pre-fill buttons.
   - Enter an incorrect password 5 times to see the **SRS §3.1.1 15-minute account lockout** simulation.
   - Open `register.html`. Type a password to view the **real-time 12+ character mixed complexity validator**. Select *Healthcare Provider* to observe the conditional **Medical License ID** field.
2. **Clinical Dashboard (Within 3 Clicks):**
   - Log in as Dr. Sarah Mitchell to open `dashboard.html`.
   - Inspect the 4 KPI stat cards, recent notes, and quick action shortcuts.
3. **Clinical Note Upload & Client-Side Reading:**
   - Click **"Upload Clinical Note"** (`upload-note.html`).
   - Click the **"Annual Physical"** fast-track button or drag a `.txt` file into the drop zone. Observe client-side file reading, file size verification (25 MB max), and the progress bar. Click **"Upload & Run Simulated Analysis"**.
4. **Interactive Analysis Workspace (Highest Priority Screen):**
   - Open `analysis.html?noteId=NOTE-001`.
   - **Split Panel:** Review original text on the left and structured extractions on the right.
   - **Linguistic Scoping:** Observe that *"denies chest pain"* is extracted with a negative strikethrough badge (not misclassified as active chest pain), while *"mother had breast cancer"* is tagged with a purple family attribution badge.
   - **Bidirectional Highlighting:** Click the source badge `🔍 Source: "Penicillin"` or `🔍 Source: "Lisinopril"`: the left panel instantly scrolls to and highlights that phrase in the original clinical narrative.
   - **Review Workflow:** Click **Accept** or **Edit** on an entity to simulate clinician sign-off.
   - **Export:** Click **"Download Report"** to generate a client-side formatted clinical summary text file.
5. **Customizable Reporting:**
   - Open `reports.html`. Select the *Monthly Departmental Clinical Summary* template.
   - Click **"Export CSV"** to generate and download a real `.csv` spreadsheet in your browser.
6. **EHR Interoperability:**
   - Open `ehr-integration.html`. Review the FHIR R4 and SMART on FHIR profiles. Click **"Lookup FHIR"** to inspect a synthetic FHIR R4 `Patient` JSON resource payload.
7. **Discussion Forum & PHI Warning:**
   - Open `forum.html`. Review clinical discussion threads, post a reply, and observe the PHI protection warning.
8. **Administrative Governance:**
   - Switch the topbar role to **Administrator**. Open `users.html` and click **"Approve License"** for pending provider Dr. Michael Torres.
   - Open `admin-submissions.html` to verify the **metadata-only privacy safeguard**.
   - Open `admin-feedback.html` to test **model comparison metrics (Precision/Recall/F1)** and the simulated **model rollback button**.
   - Open `admin-audit-logs.html` to review the immutable operational event log.

---

## 8. Frontend Service Layer & Phase 2 PHP Backend Integration Plan

The frontend was strictly architected with **mandatory Phase 2 PHP compatibility**. Page UI code is completely decoupled from data storage through the service abstraction in `assets/js/services.js`:

```javascript
// Example service call in Phase 1:
const notes = Services.Notes.getAllNotes();

// In Phase 2, this function is updated to a standard REST call without changing any HTML or UI code:
async getAllNotes() {
    const response = await fetch('/api/notes.php', {
        headers: { 'Authorization': `Bearer ${sessionToken}` }
    });
    return await response.json();
}
```

### Expected Phase 2 Backend Responsibilities & REST Endpoints:
| Domain | Expected PHP Endpoint | Backend Responsibility |
|---|---|---|
| **Authentication** | `POST /api/auth/login.php` | Password hashing (Bcrypt/Argon2id), session tokens, lockout counter, MFA verification |
| **Registration** | `POST /api/auth/register.php` | Input sanitization, password complexity check, provider license queue |
| **Note Ingestion** | `POST /api/notes/upload.php` | Server-side MIME validation, virus scan, file storage, OCR worker dispatch |
| **NLP Pipeline** | `POST /api/analysis/extract.php` | Interface with Python NLP microservice (spaCy / transformers), negation tagging |
| **Entity Review** | `PUT /api/analysis/entity.php` | Persist clinician corrections, audit logging |
| **Reporting** | `GET /api/reports/generate.php` | SQL aggregation queries, PDF generation (TCPDF / Dompdf), XLSX export |
| **EHR Bridge** | `GET /api/fhir/patient.php` | OAuth2 client credentials grant, HL7 FHIR R4 REST API client |
| **Administration** | `GET /api/admin/audit-logs.php` | Query immutable MariaDB/MySQL audit log tables |

---

## 9. Current Limitations & Non-Implemented Features (Phase 1)

In strict accordance with the university assignment guidelines, the following capabilities are **simulated prototypes only** and not implemented:
1. **No Real Backend or Database:** Data persistence relies on JavaScript memory and browser `localStorage`. Refreshing or clearing storage resets data to the baseline synthetic state.
2. **No Real Machine Learning / NLP Engine:** Analysis outputs are generated from predefined structured models and deterministic keyword matching in JavaScript. No real AI model is trained or run.
3. **No Real Authentication or Encryption:** Passwords are not hashed with cryptographic salts; no secure server-side session cookies exist.
4. **No Real External EHR / FHIR Network Connection:** The EHR interface simulates FHIR payloads client-side; no real network connections or OAuth tokens are transmitted.
5. **Simulated Multi-File Extraction for Non-Text Formats:** While `.txt` files are read client-side, `.pdf`, `.docx`, `.jpg`, and `.png` files display simulated extraction previews, as true optical character recognition (OCR) and DOCX parsing require server-side libraries in Phase 2.

---

## 10. University Evaluation Summary

| Requirement Category | Implementation Status | Primary Files |
|---|---|---|
| **Design System** | Complete | `assets/css/base.css`, `layout.css`, `components.css`, `responsive.css` |
| **Authentication & RBAC** | Complete (3 Roles) | `login.html`, `register.html`, `forgot-password.html`, `verify-email.html` |
| **Dashboard** | Complete | `dashboard.html`, `assets/js/dashboard.js` |
| **Note Upload & Validation** | Complete (25MB, Drag-and-drop, OCR <80%) | `upload-note.html`, `assets/js/upload-note.js` |
| **Analysis Workspace** | Complete (Split-panel, Negation, Highlights) | `analysis.html`, `assets/css/analysis.css`, `assets/js/analysis.js` |
| **History & Review** | Complete | `history.html`, `notes.html`, `assets/js/history.js`, `assets/js/notes.js` |
| **Custom Reports & CSV** | Complete | `reports.html`, `assets/js/reports.js` |
| **EHR Interoperability** | Complete (FHIR R4 simulator) | `ehr-integration.html`, `assets/js/ehr.js` |
| **Discussion Forum** | Complete (PHI warning, 15m edit) | `forum.html`, `assets/js/forum.js` |
| **Clinician Feedback** | Complete (Ratings, corrections) | `feedback.html`, `assets/js/feedback.js` |
| **Administration** | Complete (Users, Settings, Logs, Rollback) | `admin-dashboard.html`, `users.html`, `admin-settings.html`, `admin-audit-logs.html` |
| **Phase 2 PHP Compatibility** | Complete | Documented service layer in `assets/js/services.js` |

*Developed for academic presentation — University Software Engineering Coursework.*
