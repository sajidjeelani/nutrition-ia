# Phase 1D.5 — Authenticated patient portal and invitations

## Prerequisite

Phase 1D.4 — Practitioner Authentication & Practice Membership complete.
The final user-performed password change, old-password rejection, retained session and new-password sign-in were verified in Chrome on 2026-11-11. See practitioner-authentication.md for the role/responsive matrix and regression evidence. The original Camille seeder password no longer works in this development database.

## Identity and authorization

The existing Laravel web guard and User identity are reused. Patients have a nullable unique user_id and a separate portal_status (disabled, invited, active, suspended). One User links to one existing Patient; activation does not recreate a patient or grant PracticeMembership. Authorization derives from relationships, not a user-type string. Any staff membership prevents patient login/access; patient-linked accounts cannot use practitioner login or staff/account routes. Dual-role onboarding is deliberately unsupported and existing user emails are rejected for administrative resolution.

CurrentPatient resolves the authenticated active User, an active linked portal, a non-archived Patient and an active Practice on every request. There is no fictional resolver or patient ID supplied by the browser. Patient sessions discard staff practice/intended context. Login, activation and password change regenerate sessions; logout invalidates the session and CSRF token. Laravel auth.session checks password changes. Patient login has normalized email/IP throttling, generic failures and no password flashing. Activation GET and POST are throttled separately. Clinical and portal responses use private/no-store caching.

## Invitations and practitioner controls

PatientPortalInvitation stores a unique SHA-256 hash of a 256-bit random token, practice/patient ownership, email, expiry, status, acceptance time and creator. Raw tokens are never stored in the database or application logs. A constant-time hash comparison validates lookup. The default expiry is 72 hours, centralized in config/patient-portal.php. Revoked, expired, accepted, wrong-format, already-linked and inactive-practice invitations fail without clinical information. New links invalidate prior pending invitations.

PortalAccessStore locks the patient for invite/revoke/suspend/reactivate/activation. Activation atomically creates the hashed-password User, links the existing Patient, sets active access and accepts the invitation. Unique email/user linkage constraints reject races. Failure rolls everything back. Negative/rollback testing uses SQLite only.

The profile panel and the dedicated practice/patients/{patient}/portal view use the managePortal policy, current practice and centralized staff role configuration. Owners/admins can manage portal access without needing a clinical profile; practitioners require their active clinical profile. Cross-practice IDs return 404. Email must be explicitly confirmed. Suspension/reactivation preserves User, Patient, clinical records and check-ins. No impersonation is added.

PatientInvitationSender is an interface. Its current implementation returns a development activation URL only in local/testing, shown only to authorized staff in the immediate response. It explicitly states that email delivery is disabled. No raw link is put in a flash session. Production delivery fails closed with 503 and no committed invitation/state changes. Future email delivery is outside this milestone.

## Patient experience and safe content

Locale-aware routes: /{locale}/patient/login, /patient/activate/{token}, /patient, /patient/plan, /patient/plans/{plan}, /patient/progress, /patient/plans/{plan}/check-ins, /patient/documents/{document}, /patient/account and POST /patient/logout. French remains the default and existing locale switching preserves named routes and parameters.

The separate mobile-first patient shell has Today, Plan, Check-ins and Account navigation. It reuses the design system, account forms, pending-state handling, password toggle and approved plan/document renderers. Names and interface language can be edited; email stays read-only and clinical demographics are untouched. Native forms validate and save explicitly; there is no browser clinical storage, automatic retry, AJAX dependency or mock success.

Only the linked patient's approved plans are queried. Existing PatientMaterialSources supplies an allowlisted projection; practitioner-only notes, transcript, diagnostic formats, review state, evidence and provider metadata are excluded. Explicitly shared notes remain patient-visible. Documents additionally require patient_copy and type nutrition_care_plan or consultation_summary. GP/referral/progress-note and draft documents return 404. Accepted health-literacy explanations must be current, match source locale and retain valid source offsets; only display data is sent to the page.

Progress reuses EngagementStore and the existing meal/goal/daily tables. The plan is scoped through CurrentPatient; date, meal and goal ownership are validated server-side. Browser patient_id/practice_id are prohibited. Writes lock/revalidate the portal, then use the existing transactional upsert service. Repeated saves update stable rows. Existing practitioner engagement and Pre-Visit Brief queries consume the same persisted records. EngagementStore now derives timezone from the plan's practice, removing its staff-session dependency without changing its validations.

Existing local/testing development projections remain separate and practitioner-protected; no patient session is created by a preview.

## Database and verification status

WAMP MySQL nutrition_saas connection: PASS. Additive migration 2026_11_11_000005_create_patient_portal applied successfully. Direct pre/post-migration hashes confirm every original clinical row was unchanged. New FK verification confirms patients.user_id → users, invitation creator → users, invitation practice → practices and composite patient/practice ownership. No reset, drop or manual clinical row repair was performed.

Focused isolated portal suite: 17 tests passed. Final combined patient/practitioner authentication regression: 42 tests, 439 assertions passed, including preservation of the staff practice selection after a denied patient-portal request. All 97 frontend tests pass. Vite build passes. PHPUnit forces SQLite :memory: and never uses WAMP for destructive/negative tests. Full PHP regression: 208 tests, 3,620 assertions passed (232.79 seconds). No paid provider requests were made.

Chrome verification used the actual WAMP database and a dedicated Sève Incognito window:

- Camille created the invitation for the existing Léa Martin. The user entered the new patient password and submitted activation. The invitation is accepted, existing Patient ID 1 links to User ID 13, portal status is active, and the patient has zero staff memberships.
- Patient sign-in and POST sign-out succeeded. The approved stored plan and accepted/current “protein” explanation rendered and its explanation button opened correctly. The stored GP letter is absent from the document list and its direct patient URL returns 404. The practitioner patient directory returns 403 to the patient.
- Meal Completed, goal Working on it and daily Great were explicitly saved through the real patient forms. All statuses and fictional comments returned after full reload. A second daily comment update also returned after reload.
- Direct MySQL verification found the same meal row ID 1, goal row IDs 1/2 and daily row ID 1 with unchanged counts, matching statuses and updated portal comments; no duplicate check-ins. Meal/goal ownership relationships are valid. Original clinical history rows and clinical patient fields remain preserved.
- The authorized fictional practitioner Noa, in the same practice, saw all saved entries and the updated daily comment in Léa’s Pre-Visit Brief. Noa suspended portal access; correct patient credentials were rejected with a generic failure. Clinical records/check-ins remained intact. Noa reactivated access; patient login succeeded again and the same saved values returned.
- FR/EN switching preserved the patient account route and rendered translated navigation. Login, activation, Today, Plan, Check-ins and Account were inspected at 390/768/1024/1440 pixels. Profile/access panel, invitation-link display and active access controls were inspected at 390/768/1440. No horizontal overflow was visible in the inspected layouts. Mobile meals, form controls and account sections wrap within their containers.
- Cross-patient tests use valid unrelated plan, meal, goal and document identifiers in isolated SQLite; all are denied, and failed mixed-owner saves roll back. These negative cases were not run as destructive experiments against WAMP. No second clinical patient/plan was added merely for browser negative testing. Real Chrome verified patient/staff isolation and the actual stored GP document exclusion.

Final full regression after the middleware context-preservation correction: 208 PHP tests and 3,620 assertions passed. Blade compilation and the final migration-status check passed; all five migrations are applied. Phase 1D.5 — Authenticated Patient Portal & Invitations complete. No subsequent milestone was started.

## Changed areas

| Verification | Result / evidence |
| --- | --- |
| Real WAMP MySQL connection and additive migration | PASS; configured `nutrition_saas`, migration 000005 applied |
| Existing clinical records and ownership | Preserved; migration hashes, clinical-field snapshot and final history hashes match |
| Invitation and activation | PASS in Chrome + MySQL; accepted hashed-token invitation, existing patient linked once |
| Patient login/logout, FR/EN and staff isolation | PASS in Chrome; POST logout, translated route retained, staff directory 403 |
| Approved plan and accepted health literacy | PASS in Chrome; stored plan, ingredients and working “protein” explanation |
| Internal document exclusion | PASS in Chrome; actual stored GP letter absent and direct URL 404 |
| Meal, goal and daily check-in persistence | PASS in Chrome + MySQL after explicit save and reload |
| Repeated update without duplicates | PASS; row IDs and counts stable, updated daily text restored |
| Practitioner Pre-Visit Brief | PASS in Chrome; authorized practitioner saw all patient-saved entries |
| Suspension, preservation and reactivation | PASS in Chrome + MySQL; login rejected while suspended, restored with same saved progress |
| Cross-patient/cross-practice records and rollback | PASS in isolated SQLite; valid unrelated record identifiers, composite foreign keys and atomic rollback |
| Responsive patient pages | PASS visually at 390/768/1024/1440 in inspected sections |
| Responsive staff access panel | PASS visually at 390/768/1440 |
| Frontend regression and assets | 97 tests pass; Vite build passes |
| Paid providers | No requests made |

- New: migration 000005, patient-portal configuration, PatientPortalInvitation, Services/Portal, Portal controllers, PatientPortal/StaffIdentity middleware, routes/patient-portal.php, portal views, portal translations, patient-portal CSS, PatientPortalTest and frontend portal tests.
- Updated: Patient/User relationships, patient policy, CurrentPractice and practitioner login actor boundaries, bootstrap login redirects, route groups, service bindings, EngagementStore timezone source, shared account controller/forms, clinical patient profile panel, app CSS imports and existing frontend account-form contract.
- Local verification artifacts: storage/framework/testing/portal-database-check.php, portal-flow-check.php, migration/clinical-field baseline JSON files and test output reports. These are development QA artifacts, not application endpoints.

### Created application files

- `database/migrations/2026_11_11_000005_create_patient_portal.php`
- `config/patient-portal.php`
- `app/Models/PatientPortalInvitation.php`
- `app/Services/Portal/CurrentPatient.php`
- `app/Services/Portal/PatientInvitationSender.php`
- `app/Services/Portal/DevelopmentPatientInvitationSender.php`
- `app/Services/Portal/PortalAccessStore.php`
- `app/Http/Controllers/Portal/AccessController.php`
- `app/Http/Controllers/Portal/AuthController.php`
- `app/Http/Controllers/Portal/PortalController.php`
- `app/Http/Middleware/PatientPortal.php`
- `app/Http/Middleware/StaffIdentity.php`
- `routes/patient-portal.php`
- `resources/css/patient-portal.css`
- `resources/views/access/account-forms.blade.php`
- `resources/views/portal/`: `layout`, `login`, `activate`, `home`, `plan`, `progress`, `document`, `account`, `empty`, `access`, `access-panel` Blade views
- `lang/en/portal.php`, `lang/fr/portal.php`
- `tests/Feature/PatientPortalTest.php`
- `tests/Frontend/patient-portal.test.mjs`
- This report.

### Modified application files

- `app/Models/Patient.php`, `app/Models/User.php`
- `app/Policies/PatientPolicy.php`
- `app/Services/Access/CurrentPractice.php`
- `app/Services/Clinical/EngagementStore.php`
- `app/Http/Controllers/Access/AccountController.php`, `LoginController.php`
- `app/Providers/AppServiceProvider.php`
- `bootstrap/app.php`, `routes/web.php`
- `resources/css/app.css`
- `resources/views/access/account.blade.php`
- `resources/views/clinical/patients/show.blade.php`
- `tests/Frontend/access.test.mjs`
- `docs/practitioner-authentication.md`
- Vite-generated manifest/assets under `public/build`.

## Local entry points

Run `php artisan serve --host=127.0.0.1 --port=8000` and `npm run dev` for development, or use `npm run build` assets. Migration 000005 is already applied to the configured WAMP database; no reseed or reset is required.

- Patient sign-in: `http://127.0.0.1:8000/fr/patient/login` and `/en/patient/login`.
- Authenticated patient pages: `/{locale}/patient`, `/patient/plan`, `/patient/progress`, `/patient/account`.
- Staff portal management: `/{locale}/practice/patients/{patient-public-id}/portal`, also embedded in the clinical patient profile.
- Fictional activated patient identity: `lea.martin@example.test`. Activation was completed by the user. Do not reset existing credentials or repeat the activation token.

## Limits

No real email delivery, email verification, password-reset email, caregiver access, billing, push/SMS, new AI requests, production deployment or compliance claim. No automatic linking to an existing account. An expired/invalid activation link returns a safe 404; staff must generate another link. The pre-existing PHP Xdebug DLL warning remains an environment issue.
