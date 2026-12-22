# Phase 1C — Milestone 1: Patient management UI

## Preview routes

Replace `{locale}` with `fr` or `en`. French remains the default.

| View | Path | Named route |
| --- | --- | --- |
| Listing | /{locale}/previews/nutritionist/patients | preview.patients.index |
| Add | /{locale}/previews/nutritionist/patients/create | preview.patients.create |
| Profile | /{locale}/previews/nutritionist/patients/lea-martin | preview.patients.show |
| Edit | /{locale}/previews/nutritionist/patients/lea-martin/edit | preview.patients.edit |

Every fixture listed on the patient page has its own profile and edit URL. Unknown IDs return 404. Start the project with `php artisan serve`; use `npm run dev` for asset development or `npm run build` for a production build.

## Implemented presentation

- A twelve-record fictional directory with local search, status filtering, sorting, five-row pagination, empty state, and an explicitly labelled loading demonstration.
- Add/edit forms covering personal, nutrition, health-context and communication fields. Required-field, email, birth-date and measurement validation stays in the browser. A valid demonstration displays a notice that no record was created or changed.
- Eight patient-profile tabs: overview, consultations, nutrition assessment, goals/progress, plans, documents, appointments and notes.
- Shared cards, avatars, badges, progress indicators, timeline, modal, toast and breadcrumbs, plus consistent SVG icons.
- Nutritionist sidebar navigation connects the existing dashboard and patient pages. The language switcher preserves the current named route and fixture; profile-tab hashes are retained when switching languages.
- Workspace-scoped blue/teal styles, locally hosted Inter and Plus Jakarta Sans, mobile patient cards, responsive forms/tabs, tablet table scrolling, and responsive sidebar state.

## Created files

- `config/patient-preview.php`: fictional fixtures only.
- `lang/fr/patients.php`, `lang/en/patients.php`.
- `resources/views/layouts/patients.blade.php`.
- `resources/views/components/patients/date.blade.php`.
- `resources/views/components/patients/input.blade.php`.
- `resources/views/components/ui/icon.blade.php`.
- `resources/views/pages/patients/index.blade.php`.
- `resources/views/pages/patients/form.blade.php`.
- `resources/views/pages/patients/show.blade.php`.
- `resources/views/pages/patients/tabs/overview.blade.php`.
- `resources/views/pages/patients/tabs/consultations.blade.php`.
- `resources/views/pages/patients/tabs/assessment.blade.php`.
- `resources/views/pages/patients/tabs/progress.blade.php`.
- `resources/views/pages/patients/tabs/plans.blade.php`.
- `resources/views/pages/patients/tabs/documents.blade.php`.
- `resources/views/pages/patients/tabs/appointments.blade.php`.
- `resources/views/pages/patients/tabs/notes.blade.php`.
- `resources/css/patients.css`, `resources/js/patients.js`.
- `tests/Feature/PatientPreviewTest.php`, `tests/Frontend/patients.test.mjs`.
- This report.

## Modified files

- `routes/web.php`: four localized read-only preview routes.
- `resources/views/layouts/nutritionist.blade.php`: patient links, active states, icons and page titles.
- `resources/views/layouts/preview-shell.blade.php`: page-specific body class and style stack.
- `resources/js/app.js`: initialize the scoped patient UI.
- `vite.config.js`: patient stylesheet entry.
- Generated assets and manifest in `public/build`.

## Verification

- `npm run build`: passed.
- `php artisan test --compact`: 27 tests passed, 765 assertions.
- `node --test tests/Frontend/*.test.mjs`: 11 tests passed.
- All eight primary patient URLs returned HTTP 200 from the running Laravel server.
- Automated checks cover every fixture's profile/edit links, translated routes and dates, tab relationships, unique IDs, sidebar navigation, local filtering/sorting/pagination, validation, unnamed fields, rejection of mutation requests, and existing public/UI-kit/layout regressions.

## Boundaries and verification limits

All data is fictional. Inputs are unnamed, submission is cancelled locally, and no data is persisted, uploaded or transmitted. No patient models/tables, authentication, AI, audio capture, scheduling, payment, or administration functionality was added. Consultation and document actions open labelled preview notices. AI notes remain an explanatory placeholder only.

## Browser QA follow-up

Native Chrome computer access became available and the patient previews were reviewed in the running application.

- Desktop directory: accent-insensitive search, combined status filtering, empty state, reset, pagination and consultation-date sorting worked.
- All eight profile tabs rendered; arrow-key navigation and language switching retained the selected tab. French and English labels and dates were checked.
- The populated English edit form opened correctly. Its check action displayed the explicit no-save dialog and toast. The empty French add form displayed localized field errors and focused the first invalid field.
- The document action opened its explanatory preview dialog; Escape dismissed it. The directory loading demonstration displayed its spinner and preview label.
- Reviewed desktop appearance and profile layouts at responsive widths of 1440, 1024, 768 and 390 pixels. Mobile directory cards, filters, stacked form fields and profile tabs fitted their inspected viewport. Mobile navigation opened and Escape dismissed it. These are Chrome emulation checks, not physical-device certification or an exhaustive browser/accessibility audit.
- Fixed the redundant vertical scrollbar inside patient table containers and singular result-count wording in both languages. Rechecked the single-result directory in French/mobile and English/desktop; its table had no redundant vertical scrollbar.
- Reran the full checks after the fixes: production assets compiled, 27 PHP tests passed (765 assertions), and all 11 frontend tests passed.

QA changes: `resources/css/patients.css`, `resources/js/patients.js`, `resources/views/pages/patients/index.blade.php`, `lang/fr/patients.php`, `lang/en/patients.php`, this report and generated `public/build` assets.

The existing PHP Xdebug DLL configuration warning remains non-blocking. No backend functionality was added during this QA follow-up.

## Additional live Chrome workflow testing

Performed through native pointer/keyboard input against `http://127.0.0.1:8000`, with screenshots and accessibility state inspected after actions.

| Manual test | Observed result |
| --- | --- |
| Click Add patient, enter fictional Camille Démo with `not-an-email`, click Check form | Submission blocked; French email error shown; email receives focus. |
| Correct email to `camille.demo@example.test` and press Enter | Explicit preview-only dialog; no claim that a patient was saved. |
| Reload the form | First name, surname and email blank again. |
| Search Sarah, open the linked profile | Sarah's distinct slug, contact details and archived badge shown. |
| Open Sarah's Appointments tab | Found a bug: Not scheduled appeared alongside To confirm. |
| Reload after the fix | French badge now Non planifié; no pending-confirmation badge. |
| Switch to English | Sarah's slug and Appointments tab retained; badge reads Not scheduled. |
| Open Sarah's Overview | Timeline has only consultation and plan entries; no implied upcoming appointment. |
| Open profile dropdown, press Escape | Dropdown opens and is dismissed. |

The appointment bug was fixed in `tabs/appointments.blade.php`; the corresponding unscheduled timeline was fixed in `tabs/overview.blade.php`. Added a regression covering scheduled and unscheduled fixtures in both languages to `tests/Feature/PatientPreviewTest.php`. Full PHP suite after the fix: **28 passed, 783 assertions**. No asset source changed in this additional pass.
