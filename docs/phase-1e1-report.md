# Phase 1E.1 security foundation — implementation and verification report

12 November 2026. **Phase 1E.1 — Security, Audit & Compliance Foundation complete.** Automated, real MySQL, real Chrome and responsive verification passed. This closes the development foundation only; no production deployment or certification/compliance claim is made.

| # | Requested topic | Result / evidence |
|---|---|---|
| 1 | Baseline | PASS before changes: 208 PHP tests, 3,620 assertions; 97 frontend tests; Vite build; migrations 000001–000005 applied. |
| 2 | Security review | [Review](security-review.md): existing identity/policy/CSRF/file/provider controls, findings and deferred concerns. No penetration-test claim. |
| 3 | Threat model | [Threat model](threat-model.md): assets, actors, boundaries, IDOR/session/logging/provider/export/backup threats. |
| 4 | Audit model | AuditEvent: ULID, time, actor/practice/patient references, bounded action/resource, request correlation, HMAC IP, browser family, narrow metadata. Model update/delete blocked. |
| 5 | Audit service | AuditLogger central construction; action/metadata allowlists, same-request event deduplication and fixed safe outage reporting. |
| 6 | Audited actions | Auth success/failure/logout, selection, clinical writes/detail reads, plans/check-ins, document load/save/approval/application print, literacy saves/removals/views, invitations/access/activation, account/password/team/practice, consent. Exact categories/failure policy: [operations](security-operations.md). |
| 7 | Sensitive logging | Application calls use SafeLog fixed messages, bounded status/stage and request ID. No bodies, credentials, cookies, tokens, arbitrary exception text or caller-provided context. |
| 8 | Provider errors | Existing diagnostic classification retained; ordinary logs strip diagnostic payload/model/generation IDs. Raw provider errors remain hidden from practitioner UI. OpenAI redirects disabled. |
| 9 | Production guard | HTTP fails closed for debug/HTTPS/session/dev sender/routes/mock/audit/hot-file issues or development identity inventory. Safe production fixtures/config are supplied explicitly in authorization tests. |
| 10 | Development routes | [Complete inventory](development-routes.md); every previews/development/poc route tested with production-mode requests returning 404. UI kit guarded too. |
| 11 | Sessions / cookies | Laravel hashing, rate limits, regeneration, auth.session, active identity retained; secure cookie defaults outside local/testing, httpOnly/SameSite; current localhost HTTP verified working. Deployment proxy/encryption/cleanup decisions remain. |
| 12 | Headers | CSP, frame denial, nosniff, no-referrer, permissions policy, random request ID; HSTS on production HTTPS. No unsafe-eval; local Vite origins explicit. See operations for retained inline-style rationale. |
| 13 | Cache | Authenticated responses private/no-store; activation also no-referrer/no-store. Public static assets unaffected by Laravel middleware. |
| 14 | Recording consent | Consultation-specific persisted audio_recording history, actor/time and withdrawal; explicit unchecked obtain action; latest state gates browser start/resume and server audio processing. Fresh consent creates a new evidence row. |
| 15 | Temporary audio | Tests verify stored rejection/success and existing streaming success/failures delete uploads. Cleanup now defers until streamed callback finishes. Shutdown cleanup is best-effort; hard kill needs OS lifecycle cleanup. No persistent/public audio file or download endpoint added. |
| 16 | AI data flow | [Operation inventory](ai-data-flow.md): outbound sources, exclusions, storage flags, temporary handling and explicit save/review boundaries. No provider call made for real QA. |
| 17 | HDS deployment | [France/HDS requirements](france-hds-deployment.md), current ANS v2.1 references and publication/status caveat; actual applicability/contracts/service scope require review. |
| 18 | Privacy roles | [Role assumptions](privacy-roles.md), subject to legal/DPO review. Recording acknowledgement is not blanket GDPR consent. |
| 19 | DPIA inputs | [Technical inputs](dpia-inputs.md); no completed legal DPIA or residual-risk acceptance. |
| 20 | Retention | config/retention.php; clinical durations null/legal_review_required; [retention](retention.md); no scheduled clinical deletion. |
| 21 | Pruning | security:prune-audit and security:prune-invitation-hashes with --dry-run. Isolated tests verify pruning/dry-run/live-token protection; real MySQL dry-runs report zero eligible rows and remove nothing. |
| 22 | Diagnostic | seve:security-check read-only: local/MySQL/file-session and expected local production warnings; no secrets printed. No APP_KEY or .env/database credential changes. |
| 23 | Authorization tests | Existing cross-practice/patient, role/profile, suspended/disabled/archived/invitation/CSRF coverage retained; new owner/admin audit scope and practitioner/patient denial, consent cross-practice/composite-FK tests. |
| 24 | Audit tests | Required write + event commit; storage failure rollback; failure after event also rolls back; no false login success; scoped detail access; no body metadata; append-only; same-request deduplication; read outage remains usable. |
| 25 | Logging tests | Synthetic sentinels excluded after failed AI/clinical-document requests, login and check-in validation. Existing provider sanitization tests retained. |
| 26 | WAMP migration | PASS: real nutrition_saas connection, additive 000006 migration and subsequent nothing-to-migrate. Immediate before/after hashes/counts match for all 20 existing application tables. Post-HTTP QA clinical/plan/document/check-in/identity-link records remain unchanged; user login/remember metadata changed normally. New consent/audit records have valid MySQL FKs and ownership relationships. |
| 27 | Test isolation | PHPUnit forces sqlite :memory:, empty DB_URL; negative/rollback/pruning tests run there only. No WAMP destructive reset or deliberate failure injection. |
| 28 | PHP suite | **230 passed; 3,824 assertions; zero failures**, final php artisan test --compact. |
| 29 | Frontend suite | **99 passed; zero failures**, node --test tests/Frontend/*.test.mjs. |
| 30 | Build / views | Vite build PASS; all Blade templates cached successfully with php artisan view:cache. No new packages. |
| 31 | Chrome | PASS: practitioner consent blocked → obtained/enabled → withdrawn; no microphone or provider call. Owner/admin audit viewing and filters in FR/EN; ordinary practitioner and patient denied (403). Normal POST-backed staff/patient logout and protected-route login redirects. Patient sign-in and approved plan passed. |
| 32 | Responsive QA | PASS at actual viewport widths **1440, 768, 390 CSS px** (DevTools responsive mode, auto height 408px). Consent FR/EN, account notices, Security Activity and approved patient plan inspected. Mobile audit table replaced with labeled cards; tablet filter columns widened. No full-page horizontal overflow observed. |
| 33 | Known limitations | See below and security-operations.md; no production/GDPR/HDS/CNIL certification or readiness assertion. |

## Real MySQL + HTTP verification (not a Chrome substitute)

Using existing fictional accounts and normal application routes/controllers:

- Practitioner sign-in, stored Léa consultation workspace and no-store: PASS.
- Consent initially blocked → obtain → reload allowed → withdraw blocked → fresh obtain allowed: PASS. Final state deliberately withdrawn, preserving both history rows; no microphone or provider request.
- Practitioner denied Security Activity; logout followed by clinical redirect to login: PASS.
- Existing administrator Security Activity in FR/EN, action filter and bounded references without patient names/metadata: PASS.
- Patient sign-in, denied practice audit, approved plan in FR/EN, logout/protected redirect: PASS.
- Direct MySQL audit and consent ownership/FK checks: PASS; no manual data insertion to make UI checks pass.

A fresh admin HTTP session was used after an intended clinical redirect correctly denied the non-clinical admin. No authorization was relaxed. Chrome verification is now complete as detailed below; the earlier runtime failure was resolved by restarting the tooling.

## Files and commands

New: security/audit/retention config; migration 000006; AuditEvent/ConsultationConsent models; audit logger/exception/observer; ProductionSafety/SafeLog; SecurityHeaders/DevelopmentSurface/TemporaryAudioCleanup/AuditRequest middleware; RecordingConsent service/controller/view; SecurityActivity controller/view; security diagnostic/pruning commands; disabled invitation sender; FR/EN security translations; SecurityFoundationTest; security/privacy/hosting/retention documents.

Modified: bootstrap/app.php, AppServiceProvider, permissions/session/logging config; web routes and access navigation; practitioner/patient auth, practice selection, portal access store/controller; AI/controller logging imports and OpenAiClient redirect policy; consultation workspace/component/recorder; stored document controller/config/print JS; existing persistence/auth/provider tests and TestCase production fixture setup; frontend recorder tests. Shared UI stack/design is retained.

Review URLs (authenticated appropriate role): `/fr/practice/security`, `/en/practice/security`; recording panel at existing `/fr|en/nutritionist/consultations/{stored-consultation}/workspace`.

```
php artisan migrate
npm run build
php artisan test --compact
node --test tests/Frontend/*.test.mjs
php artisan seve:security-check
php artisan security:prune-audit --dry-run
php artisan security:prune-invitation-hashes --dry-run
```

Test output artifacts are under storage/framework/testing/security-final-*.txt (ignored generated files). No credentials are included in this report.

## Browser closure evidence — 12 November 2026

Real Chrome against the running WAMP-backed app, using fictional accounts only. Practitioner current persisted withdrawn state disabled recording; explicit obtain action plus local acknowledgements enabled Record; withdrawal persisted and removed authorization. No actual capture, upload, STT or other AI call was made. Server processing/renewal and cross-tab gates remain covered by the earlier real HTTP and isolated tests.

Administrator Security Activity showed only bounded fields. Action, actor and native date filters worked together; French switching preserved query parameters. Ordinary practitioner and patient received 403. Normal staff/patient sign-out is POST-backed; protected clinical/patient URLs returned to the appropriate login. Patient approved plan loaded in both languages.

Visual matrix: consent, account/security notices, Security Activity and patient approved plan all inspected in EN/FR at **1440/768/390 CSS px**. Shared translated controls fit; no page-wide horizontal overflow observed. Security Activity now uses labeled event cards below lg and a wrapping filter grid below xl. Desktop table retained.

Follow-up real Chrome verification on 12 November 2026 completed the remaining matrix combinations: English practitioner account/security notices at 1440/768/390 and English Security Activity at 768. This pass used auto viewport height 402px (earlier pass 408px). Account fields, full password-strength guidance and buttons were checked by vertical scrolling, without editing/saving account or password data. Tablet audit filters, full-width Apply filters, labeled timestamps/actors/actions/resource categories and long action names remained readable without page-wide overflow. Administrator signed out normally afterward. No additional application change, microphone capture or provider request was needed. The stopped Laravel development server was restarted; WAMP MySQL connection/ownership checks passed. No database service configuration or credentials were changed.

Authenticated clinical and patient HTML Network checks: 200, Cache-Control no-store/private, CSP, nosniff, frame denial, referrer and permissions policies present. Allowed pages had zero console messages; intentional 403 tests produced only the expected failed-resource message. Network spot-checks showed local assets and no unexpected provider requests. Browser was left signed out with DevTools closed.

Post-fix regression: 230 PHP tests / 3,824 assertions; 99 frontend tests; Vite build passed, zero failures. Outputs: storage/framework/testing/security-browser-final-*.txt. Tests remained SQLite :memory:, never WAMP. No schema or clinical-data changes in this closure.

## Remaining production evaluation

This application-level append-only model is not immutable against database administrators. Read audit can be lost during outage; required writes fail closed. Cross-tab withdrawal blocks new capture/resume/upload but does not remotely stop an already running microphone immediately. Native browser print/screenshot is outside application print auditing. Historical logs need separate restricted retention/cleanup. Hard-termination audio cleanup, encrypted host/database/backups, monitoring/restore tests, rights workflows, provider DPA/location/transfers, legal retention/roles/DPIA/HDS scope, MFA/password recovery and operational incident response remain work outside this foundation. Existing PHP CLI Xdebug-extension-path warning remains an environment issue; it did not prevent checks from passing.
