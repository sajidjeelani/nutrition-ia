# Phase 1E.3 — Identity security foundation

12 November 2026, closed 13 November 2026. **Implementation, automated verification and the manual Chrome security-flow QA passed** (see "Closure — 13 November 2026" below, which supersedes the "pending" notes in rows 29–30 and the earlier manual update). No next milestone started, deployment, provider provisioning, real email, SMS, clinical feature or compliance claim.

## Requested completion record

| # | Topic | Result / evidence |
|---|---|---|
| 1 | Baseline | Phase 1E.2: 239 PHP tests / 3,903 assertions; 99 frontend tests; Vite/Blade passed; WAMP migrations 000001–000006. |
| 2 | Auth findings | Existing custom Laravel session auth retained; separate staff/patient identities, active status, membership, practitioner/patient context, policies, CSRF and auth.session remain. No starter kit. |
| 3 | MFA strategy | Fortify 1.42 primitives only, routes disabled; framework encryption, Google2FA TOTP, local QR, standard recovery generator. No manual cryptography or enabled passkey feature. Compatible Symfony security updates applied; Composer reports no advisories. |
| 4 | Migration | Additive 000007 applied to configured WAMP nutrition_saas: four nullable MFA fields and standard hashed password_reset_tokens table. No user recreation, data reset or clinical ID changes. Rollback deliberately requires reviewed recovery. |
| 5 | Enrollment | Current-password confirmation → random encrypted setup key/QR → valid TOTP → confirmed timestamp → encrypted eight-code set → one-time display → acknowledgement. Generating a secret alone does not activate MFA. Tested. |
| 6 | Challenge | Correct password for enabled staff creates a bounded pending session, not an authenticated user. TOTP/recovery proof revalidates active actor/membership and completes session auth. Stale/expired pending state denied. Tested. |
| 7 | Recovery codes | Row-locked one-use consumption and audit in one transaction. Password plus fresh factor required for regeneration/disable; regeneration invalidates old set, shown once. Audit failure rolls back consumption and prevents login. Tested. |
| 8 | Enforcement | Central staff gate, configured on by default in staging/production, off locally/testing. Confirmed MFA is enforced even locally. Only setup/verification/logout/help remain available until required factors are satisfied. ProductionSafety rejects disabled enforcement. Tested. |
| 9 | Lost factors | Recovery code first; otherwise administrator/support-controlled identity verification required. No email bypass, automatic reset or impersonation feature. Future dual-control procedure documented. |
| 10 | Staff reset | Localized forgot/reset forms use Laravel database password broker, 60-minute expiry/60-second issuance throttle, generic request response and strong existing policy. Token consumed, remember token rotated, hash/session protections retained, MFA unchanged. Tested. |
| 11 | Patient reset | Separate localized patient routes with server-side actor eligibility, no staff/dual-role crossover. Patient portal continues independently of staff MFA requirement. Tested. |
| 12 | Email verification | Canonical Laravel signed links, current user/email checks, 60-minute expiry, resend throttle, existing verified timestamp. Invalid/expired links denied; already-verified safe. Tested. |
| 13 | Activation decision | New secure single-use patient invitation activation marks email verified: invitation possession is email proof. No redundant mail. Existing development rows were not auto-verified. Future email change deferred. Tested. |
| 14 | Mail abstraction | Provider-neutral AccountMail + fixed localized Laravel Mailable templates; SMTP-first outside development. Local/testing force array, local latest capture encrypted in private storage. Private preview command expires access after one hour. |
| 15 | Scaleway TEM | Preferred candidate; **NOT PRODUCTION APPROVED**. Current primary-source research and metadata-retention concern in [account-security.md](account-security.md). |
| 16 | Brevo | Fallback candidate; **NOT PRODUCTION APPROVED**. EU/DPA review, bounded logs, previews/tracking off and DNS authentication required. No automatic fallback. |
| 17 | Content policy | Only generic account/security text, secure link and expiry/support instructions. No clinical objects/text, secret/recovery-code emails or tracking pixels. Minimal inline email styling, localized expiry from config. |
| 18 | Mail guard | Disabled/unapproved/missing SMTP credential or sender/unverified sender/insecure or override transport/HTTP canonical URL blocks account email. Direct approved SMTPS only; no log/failover fallback. Test transport never sends externally. |
| 19 | Security notices | Password change/reset, MFA enable/disable and code regeneration prepare/send minimal notices after DB commit. Delivery failure bounded-audited without undoing committed account change. |
| 20 | Audit | Added closed event vocabulary for enrollment/enable/disable/recovery use/regeneration, reset request/completion, verification send/completion and mail success/failure. No body, token, TOTP or recovery value. Existing audit storage contract retained. |
| 21 | Throttles | Account-bound five/minute second-factor limiter, separate setup/password-confirm/change limits, five/minute recovery HTTP limits, broker issuance interval, three/minute verification resend. |
| 22 | Host/link security | Independent URL generator rooted at configured APP_URL ignores request Host/forwarded headers. Production rejects other hosts, requires HTTPS. No-store/private, no-referrer, CSP, DENY, nosniff; no code/password flash/browser storage. Tested. |
| 23 | Safety diagnostics | seve:security-check reports MFA/email verification, encryption-key presence, reset expiry, canonical-host presence, mail approval/sender/SMTP configuration and existing production blockers without secrets. Local exit succeeds; production remains blocked. |
| 24 | WAMP preservation | Connection PASS, migration applied, post-migration inventory PASS. Practices 2, practitioners 4, users 8, memberships 8, patients 2, consultations 3, plans 1, documents 1, meal/goal/daily check-ins 1/2/1. **Pre-migration fingerprint capture failed from memory exhaustion; sequence continued to migration. Cannot assert a completed pre/post comparison.** Fixed streaming/scoped script captured a post-migration baseline; later comparison shows only audit_events changed by the normal browser reset request. Clinical/account row hashes remain unchanged since that baseline. Nullable MFA fields initially all null; original .env and APP_KEY not edited. |
| 25 | Test isolation | phpunit.xml forces testing + SQLite :memory: + empty DB_URL. New tests assert both settings; all failures/rollback/cross-practice cases isolated. Production-fixture helper now supplies verified/MFA-proven test identities without bypassing policies or CSRF. |
| 26 | PHP | **263 passed, 4,209 assertions, zero failures.** Last full run: 263 tests / 4,209 assertions. Final focused follow-up: 47 passed / 619 assertions, including the 24 security tests with QR/challenge rendering, token-flash exclusion and guest login no-store checks. Full suite includes original authorization regression. |
| 27 | Frontend | **99 passed, zero failures.** No new JavaScript dependency or authentication browser persistence. Existing jQuery/Bootstrap controls retained. |
| 28 | Build / Blade | Vite build PASS; Blade view cache PASS. Pre-existing missing Xdebug DLL warning remains; PHP command wrapper can report stderr despite passing PHPUnit output. |
| 29 | Real Chrome | PASS: FR/EN forgot form, generic FR request confirmation using existing fictional practitioner, encrypted local capture, private captured-email preview and real reset link opening, token/email preserved across language switch. **User enrollment confirmed:** QA practitioner MFA confirmed and recovery acknowledgement persisted in MySQL; enrollment/enabled audit events present. Chrome security page shows enabled state, clinical patient directory loads after enrollment, POST logout works, and correct password on a fresh sign-in stops at the guest MFA challenge. **Fresh TOTP login PASS:** user entered the authenticator code privately; Chrome accessibility state confirms /en/nutritionist/patients and MySQL records a subsequent successful-login audit event, with MFA confirmation/acknowledgement still present. **Pending:** recovery login/replay/regeneration, final reset/new-vs-old password checks with MFA retained, patient reset completion and verification-link completion. No WAMP negative auth corruption or manual factor insertion. |
| 30 | Responsive | Forgot form inspected in FR/EN desktop/mobile and tablet; reset form inspected FR/EN at **1440/768/390**, contained controls, no visible horizontal overflow. Mobile menu/language switch works. Fixed inherited 13ch heading limit. **Challenge additionally inspected FR/EN at 1440/768/390 with contained controls and working language navigation after normalizing browser page zoom to 100%.** English verification notice additionally inspected at normal desktop size. Pending: setup/QR/codes and the verification-notice FR/EN matrix at all three widths. No blanket responsive closure claim. |
| 31 | Limitations | SMTP/provider approval and real delivery unavailable by design. Production patient invitation dispatch remains disabled, template/canonical link foundation prepared. Full Chrome security-flow closure requires user actions under Computer Use skill. Pre-migration comparison gap cannot be retroactively filled. |
| 32 | Production blockers | Approved hosting/HDS allocation, legal/DPA/privacy/security/retention reviews, hardened secret/session/shared-cache infrastructure, tested backups/restores/monitoring, domain/DNS/sender and email-provider approval/credentials, removal of fictional identities, controlled recovery operations, remaining Chrome QA and existing AI approval gates. No production-readiness or compliance certification. |

## Manual verification update — 13 November 2026

- Final-closure regression rerun: **263 PHP tests passed / 4,229 assertions**, **99 frontend tests passed**, Vite build PASS, Blade cache PASS, migrations 000001–000007 all applied. PHPUnit still forces SQLite `:memory:` and an empty DB_URL; WAMP was not reset or reseeded. `seve:security-check` permits local development and continues to list production blockers. Existing Xdebug DLL warning remains.
- Real HTTP header spot-checks on EN challenge, FR/EN forgot-password, an EN reset-form URL with a non-secret placeholder, and the unauthenticated verification redirect confirm `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer`, CSP, `X-Frame-Options: DENY`, and `X-Content-Type-Options: nosniff`. The challenge correctly returns 403 without a pending first-factor session. This does not claim a full authenticated responsive or console matrix.
- A separate **closure-only** hash/count baseline was captured before today's recovery/reset flows (21 tables, security metadata excluded from User comparison). Follow-up read-only comparison passes for identities, ownership and clinical data. The original post-migration baseline is untouched; the historical missing pre-migration comparison remains unresolved. Recovery codes remaining: eight; recovery-use audit count: zero. The browser is prepared at the recovery challenge awaiting user entry of one unused recovery code.
- Email verification **PASS on real WAMP MySQL and Chrome**: the signed-in fictional QA practitioner requested a link through the normal verification form; the local array transport captured the email without external delivery. The user opened its signed link, and Chrome returned to the stored patient directory. Direct database verification confirms `email_verified_at` is populated and exactly one `account.email_verified` audit event exists. MFA confirmation and recovery-code acknowledgement remain present.
- The latest fresh login succeeded with an authenticator code. Recovery-code consumption remains unverified manually: `security.mfa_recovery_used` is still zero. Recovery login/replay/regeneration, completed staff/patient password resets, and the remaining responsive matrix are still pending. The milestone is not fully closed.

## Closure — 13 November 2026

Manual QA on WAMP MySQL with the fictional QA practitioner (`practitioner.qa@example.test`) and patient (`lea.martin@example.test`); every step verified against audit events and table state through the ignored `storage/tools` diagnostics, never by reading factor material. No reset, reseed or manual factor insertion.

| Flow | Result |
|---|---|
| Recovery-code regeneration | PASS — `security.mfa_recovery_regenerated`, new set of 8, acknowledgement recorded, recovery-state fingerprint changed. |
| Recovery-code login | PASS — `security.mfa_recovery_used`; codes 8 → 7. |
| Recovery-code replay | PASS — reused code rejected with the generic "could not verify" message; still 7 codes, fingerprint unchanged, no new use event. |
| Staff password reset | PASS — request, `account.password_changed` + `authentication.password_reset_completed`, token consumed; next login still required MFA. No failed-login event was recorded for the user's old-password attempt, so rejection of the old password in the browser is **not independently evidenced**; a changed salted hash alone does not prove it. Automated coverage (`AccountSecurityTest`) asserts that the old password is rejected after reset. |
| Patient password reset | PASS — a request through the **staff** form for a patient address correctly created no token (generic response, no enumeration); the patient form created a token, the captured link reset the password, token consumed, `password_changed` notice queued, patient portal login succeeded. |
| Responsive matrix | PASS — setup/QR, recovery codes, security management, challenge and verification notice rendered FR/EN at **1440/768/390** (real Blade output from the SQLite test harness, captured with headless Chrome; 390 measured inside a 390 px frame because headless Chrome's minimum window is 504 px). Contained controls, no horizontal overflow. Fixed: the new "Trusted browsers" heading inherited the global `h2` size. Noted, not changed: the shared marketing header has almost no side gutter at 390/768. |
| Clinical/identity baseline | PASS throughout; only the new `trusted_devices` table differs. |

Preview HTML files holding live links were deleted after each flow; only encrypted `.capture` files remain.

### Addition: trusted browsers ("Trust this browser")

Added at the user's request so that the second factor is asked again only on a new browser or device.

- Challenge and step-up show "Trust this browser for N days" (ticked by default, warns against shared computers). Passing the factor with it ticked issues a random 64-hex token in an encrypted, HTTP-only, SameSite=lax cookie `seve_trusted_device`; the database (`trusted_devices`, migration **000008**, applied additively) stores only its SHA-256 hash.
- Trust is bound to the user, a version-stripped user-agent hash (browser updates keep trust; another browser/OS does not) and a stamp of password hash + TOTP secret + email. A password change/reset, disabling or re-enrolling MFA, expiry, or "Stop trusting all browsers" on the security page ends it. Recovery-code use/regeneration does not.
- `MFA_TRUSTED_DEVICE_DAYS` (default 30, 0 disables); `ProductionSafety` flags `mfa_trusted_device_window_too_long` above 30; `seve:security-check` prints the window. Max 10 trusted browsers per user. A remember-me session restored on a trusted browser skips step-up.
- Audit: `security.mfa_device_trusted`, `security.mfa_trusted_device_used`, `security.mfa_trusted_devices_revoked`. Verified in Chrome: trusted at sign-in, next sign-in skipped the code.
- Files: TrustedDevices service, TrustedDeviceTest (8 tests), migration 000008, `identity/trust-field.blade.php`; LoginController, MfaController, StaffSecurity, routes/identity.php, identity/{challenge,mfa}.blade.php, lang/{fr,en}/identity.php, config/{mfa,audit}.php, ProductionSafety, SecurityCheck, .env.example.

Final regression: **271 PHP tests / 4,395 assertions passed**, 99 frontend tests, Vite build and Blade cache PASS; migrations 000001–000008 applied. The project was placed under git (initial commit) on the same day.

Phase 1E.3 is closed. No next milestone started, deployment, provider provisioning, real email or compliance claim. Production blockers in row 32 still apply.

## Changed files

- Dependencies/configuration: composer.json, composer.lock, .env.example, bootstrap/app.php, config/{mfa,fortify,account-mail,mail,audit}.php; migration 2026_11_12_000007_add_account_security.php.
- Identity: User.php; AccountIdentity, AccountLinks, AccountMail, MfaProof; MfaController, RecoveryController, VerificationController; existing staff LoginController and AccountController; AccountMessage Mailable.
- Gates/operations: StaffSecurity, CanonicalAccountHost, SecurityHeaders, AuditRequest, ProductionSafety, SecurityCheck, AccountMailPreview; AppServiceProvider; existing PortalAccessStore and DevelopmentPatientInvitationSender.
- Routes/localization: routes/{web,identity}.php; LocaleUrl; lang/{fr,en}/identity.php and French security-validation messages.
- Blade: resources/views/identity/{layout,mfa,proof-field,codes,challenge,recovery,verification}.blade.php; mail/account.blade.php; existing marketing layout, staff login/account and patient login links/status.
- Verification/docs: AccountSecurityTest.php and production fixture helper in TestCase.php; this report, account-security.md and the updated provider-status cross-reference in providers-and-ai.md. Ignored workspace-only diagnostic scripts under storage/tools capture hash/count inventories without exporting private rows.

## Entry points

- Staff security: `/fr/account/security`, `/en/account/security` (authenticated).
- Challenge: `/fr/two-factor-challenge`, `/en/two-factor-challenge` (pending first factor required).
- Staff recovery: `/fr/forgot-password`, `/en/forgot-password`.
- Patient recovery: `/fr/patient/forgot-password`, `/en/patient/forgot-password`.
- Verification notice: `/{locale}/account/security/verify-email` (authenticated).
- Local email: `php artisan seve:mail-preview fictional-address@example.test`; private HTML contains a bearer link, must not be shared/committed and should be deleted after QA.

Commands: `php artisan serve --host=127.0.0.1 --port=8000`, `npm run build`, `php artisan view:cache`, `php artisan test --compact`, `node --test tests/Frontend/*.test.mjs`, `php artisan seve:security-check`. Migrations 000007 and 000008 are already applied; do not reset or reseed WAMP.
