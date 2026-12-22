# Phase 1D.4 — Practitioner authentication and practice membership

## Close-out and initial inspection

Phase 1D.3 — Persisted Documents & Health Literacy complete.

Before authentication changes, all 166 PHP tests (3,183 assertions), 89 frontend tests and the Vite build passed. Chrome verified a real MySQL document save/reload/edit/approval/read-only cycle, accepted explanation save/reload and patient interaction, including 390px and a French stored-document view. All original baseline records were unchanged.

Inspection found Laravel 13's standard session web guard and Eloquent provider configuration but no User model, users table, membership table or working authentication. The premium localized login was a non-submitting preview. ClinicalContext used a local/testing fictional practitioner resolver. Runtime session driver was `file`; hashing driver was Laravel `bcrypt`. Web CSRF protection was already enabled.

## Identity and access

- User: UUID, normalized unique email, Laravel hashed password, name, locale, active/disabled status, nullable verification/login timestamps and standard remember token. Password and remember token are hidden from serialization. No identity is inferred from the fictional practice slug for real clinical requests.
- PracticeMembership: UUID, practice/user pair unique, role, active/suspended/invited status and joined timestamp. The authenticated user must have an active membership in an active practice. A single membership selects automatically; multiple memberships require an explicit selection. Every request validates the selected session practice again.
- Practitioner retains its clinical ID and ownership. Nullable user_id plus a composite membership foreign key guarantees the linked identity belongs to the same practice. Camille's existing profile is linked in place; no consultation, plan or document is reassigned.
- Central matrix in config/permissions.php: owner = clinical/team/practice/ownership; admin = clinical/team/practice; practitioner = clinical. Clinical permission additionally requires an active linked Practitioner in the selected practice (**Option B**). Record policies and existing scoped queries remain in force. Document creator restrictions remain unchanged.
- Owner/admin manage team and basic practice settings. Admin cannot change an owner or grant owner role. Practice row locking serializes membership updates; last active owner protection and self-suspension prevention are enforced server-side. Invited and suspended members cannot enter clinical routes.

## Session and route behavior

Localized GET/POST `/{locale}/login` authenticates the web guard, uses a normalized email/IP rate-limit key, generic failures, session regeneration and last_login_at. A same-origin clinical/practice/account intended destination can be restored; otherwise `/{locale}/application` routes to patients or account according to permission. Laravel's standard Remember me is supported.

Logout is POST-only, invalidates the session and regenerates CSRF. Practice selection is POST-only and regenerates the session, drops prior intended destinations and stores only the selected practice ID. Disabled accounts are signed out on subsequent protected requests. Laravel auth.session also rejects sessions with an outdated password hash. Password change requires current password and a confirmed new password of at least 12 characters with mixed case, number and symbol; remember tokens rotate and the current session regenerates. Native POST forms use CSRF, browser validation, pending-state duplicate submission prevention and no automatic retries. Back/forward cache restores controls.

All real nutritionist routes require auth, active account, session validation, active practice membership and active clinical profile. Account routes require an active authenticated account; team/settings additionally enforce their gates. Development patient routes remain local/testing only and now also require the practitioner context. Preview fixtures remain independent of stored records. No patient authentication was added.

## Local development

Run additive `php artisan migrate`, then `php artisan db:seed --class=DevelopmentAuthSeeder`.

**FOR LOCAL DEVELOPMENT ONLY:** `camille.bernard@example.test`. The seeder initially uses `Seve-Local-2026!`, but the user changed this account password during manual QA on 2026-11-11; the initial password no longer works.
The seeder refuses production, preserves existing passwords on rerun and never reassigns an existing practitioner link.

Optional isolated access QA fixture: `php artisan db:seed --class=DevelopmentAccessVerificationSeeder`. It creates a separate fictional practice and `alex.horizon@example.test` / `Horizon-Local-2026!`, also local/testing only. This account must never access Léa's practice.

The local Team form creates fictional accounts directly with a temporary password and optional clinical profile (required profession for practitioner role). It sends no email and refuses execution outside local/testing. Existing emails are rejected rather than silently granting membership. Suspended membership can be reactivated; invitation delivery and removal workflows are deferred.

Routes: `/{locale}/practice/choose`, `/practice/team`, `/practice/settings`, `/account`, existing `/nutritionist/patients` and `/nutritionist/consultations`. Public login links keep the existing named marketing.login route. French remains the default; all new labels have matching FR/EN keys. Saved clinical content is not translated by changing interface locale.

## Migration and preservation

Migration 000004 creates InnoDB users/memberships and adds nullable practitioner.user_id, unique practice/user and foreign keys to users and membership. The first WAMP run revealed default MyISAM tables and stopped before its final foreign keys. The migration was made safely resumable: it converts only the newly created auth tables to InnoDB and adds missing constraints/columns/indexes. No table or data was dropped. Existing Practitioner ID 1 and all original clinical foreign-key IDs remain unchanged. Direct MySQL checks verify the original non-practitioner row fingerprints, original ownership IDs and profile/membership consistency. The only intended original Practitioner changes are the new user link and updated timestamp.

## Verification

Full regression: 191 PHP tests passed (3,409 assertions); 93 frontend tests passed and the Vite build passed. Chrome confirmed localized guest redirection, Camille’s sign-in, logout and access to Léa’s existing consultation, approved plan and document. On 2026-11-11, dedicated Incognito Chrome checks also confirmed owner Team access and last-owner demotion protection; an administrator without a clinical profile can open Team but receives clinical 403; a practitioner can open Patients but receives Team 403; a suspended membership receives application 403; a disabled user receives a generic login failure; and Alex in the second practice receives 404 for the copied existing patient ID. A multi-practice user sees exactly two assigned practices and selecting Horizon restores that practice in Settings; French language switching preserves the selected practice. Login, Choose Practice, Team, Practice Settings, My Account and Patient directory were visually checked at 390, 768, 1024 and 1440 pixels, with contained controls and no visible horizontal overflow in the inspected areas. The user performed the password change on 2026-11-11. Chrome showed the password-updated confirmation, the current session retained clinical access, and a subsequent sign-in with the original password was rejected. The user then signed in with the new private password, and Chrome confirmed Camille’s authenticated patient directory. Phase 1D.4 — Practitioner Authentication & Practice Membership complete. Automated tests force SQLite :memory: and never run against WAMP MySQL. The focused authentication suite covers authentication/session lifecycle, statuses, rate limiting, safe intended URL, multi-practice selection/revalidation, role controls, owner protection, direct onboarding, password hashing/change, CSRF, original clinical ownership, production guards, FK constraints and localized screens. Existing clinical security suites now authenticate a real seeded identity without weakening scope assertions.

## Limitations

No patient authentication, email invitations, password-reset email, email-verification requirement, billing, notifications, production provisioning UI, full audit history or hosting/security certification. Auth event logs contain identifiers only; no credentials or clinical content. Development fixture credentials are not production credentials. The pre-existing Xdebug DLL warning is outside this change.
