# Clinical Note Analysis System (CNAS) — Front-end Prototype

> Software Engineering course project.
> This folder is the **prototype**: plain HTML, CSS and JavaScript, no server.
> The final system will be built in **plain PHP + MySQL** as described in our SRS and SDD.

---

## 1. What this prototype shows

The pages follow our SRS (CNAS_SRS_v1.0). Requirement IDs (FR-xx, NFR-xx) appear in code comments and on screen so each feature can be traced back to the SRS.

| Area | What you can try | SRS |
|---|---|---|
| Roles | Doctor, Nurse, Admin and Patient. Each role has its own menu, and pages are blocked for the wrong role. | FR-07 |
| Sign-up | Password of 8+ characters with letters and digits, simulated email verification, then admin approval for Doctor/Nurse/Admin. Patients become active right after verifying. | FR-01 – FR-03 |
| Login | 5 failed attempts lock the account for 15 minutes. Idle sessions are logged out (time set by the admin). | FR-04, FR-06 |
| Notes | Upload TXT/DOCX/PDF/JPG/PNG (size and types from admin settings). OCR is simulated; low OCR confidence is marked for review. | FR-15, FR-16 |
| Analysis | Rule-based demo analyser: diagnoses, symptoms, medications (dose/route/frequency only when written in the note), allergies, negation, uncertainty and family history. Clinician accepts, edits or rejects each item. | FR-17 – FR-30 |
| Alerts | Allergies and critical findings at the top of the review page. | FR-28 |
| Reports | Report builder with CSV export. | FR-36 |
| Feedback | Doctors and Nurses rate accuracy and usefulness (1–5) and report missed terms. Admin reviews low ratings and adds reported terms to the dictionary; the analyser then finds them. | FR-34, FR-35 |
| Mock EHR | Simulated FHIR R4 API: Patient, Condition, MedicationStatement, Observation, built from the analysed notes. Clearly marked as not connected to a real hospital. | FR-40, FR-41, NFR-29 |
| Forum | Threads and replies, PHI warning, moderation. | FR-42 – FR-45 |
| Admin | Approve/reject sign-ups, suspend/reactivate, link patient accounts, system settings, audit log. | FR-03, FR-08, FR-10, FR-12 |
| Patient portal (final phase) | Book appointments (confirmed automatically, max 3 upcoming), cancel up to 24 h before, see records only after the account is linked at the clinic. | FR-46 – FR-54 |
| Appointments (Doctor/Admin) | See bookings, cancel, mark completed or no-show, link the patient's account after checking the national ID. | FR-47, FR-52 |

### What is simulated (NFR-29)
- **No backend and no database.** Data lives in the browser (`localStorage`). Clearing site data resets everything.
- **Passwords are not hashed** and the demo accounts share one password. The PHP version uses `password_hash()`.
- **Email** verification and password reset links are shown on screen instead of being emailed.
- **OCR** returns a made-up confidence score.
- **Analysis** is keyword matching in JavaScript, not a trained model. The optional scispaCy service in the SDD is not connected.
- **EHR** is a mock built from the demo notes.

All patients and notes are fictional. Never enter real patient data.

### Look and feel
- "Clinical chart" theme in `assets/css/chart-theme.css`, loaded last on every page. Colours and sizes are tokens in `base.css`.
- Fonts are bundled in `assets/fonts` (no internet needed): **Atkinson Hyperlegible** for the interface (made for legibility; its slashed zero keeps 0 and O apart in MRNs and doses) and **Source Serif 4** for page titles and note text. Both use the SIL Open Font License.
- On the review page every finding is highlighted in the note in its type's colour, and the finding cards use the same colours. Click a highlight to jump to its finding.

---

## 2. How to run

Any static web server works. From the project folder:

```bash
python -m http.server 8000
```

Then open <http://localhost:8000/>. You can also double-click `index.html`, but some browsers limit `localStorage` for `file://` pages.

### Demo accounts
All demo accounts use the password `password123!` (prototype only). The login page has buttons that fill these in.

| Role | Username |
|---|---|
| Doctor | `sarah.mitchell` |
| Nurse | `james.rodriguez` |
| Admin | `admin` |
| Patient (final phase) | `jordan.taylor` |

`Dr. Michael Torres` is waiting for admin approval, so you can test the approval flow.

---

## 3. Things to test

1. **Sign-up → verify → approve:** register as a Nurse, click the simulated verification button, try to log in (blocked: waiting for approval), log in as `admin`, approve the account in *User Management*, then log in as the new Nurse.
2. **Patient booking:** log in as `jordan.taylor`, book an appointment, try a 4th booking (refused), cancel one.
3. **Linking:** as `admin` (User Management) or as the Doctor (Appointments page), link Jordan's account after ticking the ID-check box. Jordan's *My Records* tab then shows reviewed notes only.
4. **Analysis:** upload a note as the Doctor, open the review page, accept/edit/reject items.
5. **Feedback loop:** as the Nurse, rate an analysis and report a missed term. As `admin`, open *Analytics & Feedback Review* and click *Add to dictionary*. New analyses now find that term.
6. **Role check:** while logged in as the Nurse, open `users.html` directly. The page shows "Access denied".

---

## 4. Folder structure

```
├── index.html, login.html, register.html, verify-email.html,
│   forgot-password.html, reset-password.html        # public pages
├── dashboard.html, upload-note.html, notes.html,
│   analysis.html, history.html, reports.html        # Doctor / Nurse
├── appointments.html                                 # Doctor / Admin bookings
├── forum.html, feedback.html, ehr-integration.html,
│   settings.html, help.html                          # shared pages
├── admin-*.html, users.html                          # Admin
├── user-dashboard.html                               # Patient portal (final phase)
└── assets/
    ├── css/                                          # design tokens, components, layout
    └── js/
        ├── mock-data.js     # fictional users, notes, analyses, settings
        ├── services.js      # all "backend" logic (will become PHP)
        ├── utils.js         # helpers
        ├── navigation.js    # menus per role, idle timeout
        ├── app.js           # login check and role check on every page
        └── <page>.js        # one script per page
```

`services.js` is written so each service maps to a PHP class in the SDD (AuthService, NoteService, AnalysisService, AppointmentService, PatientRecordService, FeedbackService, EHRService, AdminService).
