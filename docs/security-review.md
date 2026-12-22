# Phase 1E.1 security review

Review started 2026-11-11 against the existing Laravel application. This is a code/configuration review and development verification, not penetration testing, certification, legal approval or production readiness.

Baseline before changes: 208 PHP tests / 3,620 assertions, 97 frontend tests, zero failures; Vite build passed; migrations 000001–000005 applied to WAMP MySQL nutrition_saas. Tests force SQLite :memory:. No credentials or APP_KEY were read out, changed or rotated.

## Existing controls

- Laravel session guard, bcrypt, strong confirmed passwords/current-password checks, session regeneration, auth.session invalidation, normalized email/IP throttling and POST logout.
- Active User, active PracticeMembership and current-practice revalidation; clinical access additionally needs an active Practitioner profile. Patient identity is a separate unique Patient/User link, with active portal/practice and no staff membership.
- Scoped public-ID queries, policies and composite database foreign keys; approved-only patient plan/document projections and current accepted health-literacy ranges. GP/referral/internal content is excluded.
- Laravel web CSRF protects mutations. Existing development patient routes have local/testing restrictions and require a practitioner. Development seeders and invitation delivery refuse production.
- AI services use bounded inputs, manual review/evidence boundaries, no automatic retries and generally fixed error categories. OpenRouterDiagnostics already discards raw provider messages/headers. FFmpeg uses pipes, bounded output and process cleanup. Uploaded audio is PHP temporary input and controllers unlink it in finally blocks.
- .env and generated logs/build/vendor artifacts are ignored. No password-reset email, verified-email onboarding, production mail or production backup system exists.

## Findings and implementation plan

| Risk found | Foundation change |
| --- | --- |
| No persistent access/security audit | Central bounded AuditLogger, append-only event model, critical mutation transactions and best-effort read audit |
| Clinical consent is currently checkbox-only | Persist consultation-specific recording authorization, explicit obtain/withdraw actions, fresh browser permission check and server audio gate |
| Public preview/POC AI routes remain registered without an environment boundary | Local/testing guard for every previews/development/POC route, tested in production mode |
| No centralized production configuration refusal | Read-only diagnostic and fail-closed HTTP configuration validator; development convenience remains local |
| No consistent request correlation/response hardening | Random request ID, safe exception logging and conservative CSP/headers/cache policy |
| Potential unbounded model/diagnostic values and default exception bodies in logs | Minimized structured security logger and safe generic exception reporting; no raw URL/query, request body, exception message or trace in production logs |
| Recording consent cannot be checked across tabs | Server authorization immediately before microphone access/resume and again before stored audio processing |
| No reviewed retention/pruning policy | Explicit nullable clinical retention, dry-run/manual audit pruning and invitation-hash minimization foundation; no scheduled clinical deletion |
| Hosting/provider/backup responsibilities unresolved | Threat model, AI flows, subprocessors, HDS deployment, privacy roles, DPIA inputs and recovery documentation |

## Deferred organizational/production work

Confirm controller/processor roles and lawful bases with legal/DPO review; complete an AIPD where applicable; assess HDS applicability and certified contractual scopes (including administration/backups), actual provider processing regions/DPAs/transfers, incident response, data-subject rights, staff training and access reviews. Evaluate MFA, network/host/database hardening, key custody, encrypted storage/backups, independent security testing, restore exercises and operational monitoring. WAMP encryption at rest is not asserted. No clinical retention period is assumed for every French dietetic practice.

## Implemented foundation and verification

Audit/consent models and additive migration; central audit service, HTTP transaction boundary and observers; scoped Security Activity; consent obtain/withdraw and capture authorization; bounded ordinary logs and exception reporting; fail-closed configuration/development guards; headers/CSP/cache; diagnostic/manual retention commands and documentation are implemented. See security-operations.md for exact coverage and failure policy.

The first regression exposed premature middleware audio deletion before streaming callbacks. Cleanup now wraps stream execution, with existing controller finally cleanup retained. Isolated tests cover both stream success/failures and stored upload rejection. Production-mode tests now supply safe HTTPS/cookie configuration and non-development fixture identities so authorization/CSRF assertions still test their intended boundary; separate tests prove unsafe config and development identities fail closed.

WAMP MySQL migration 000006 succeeded. A hash/count snapshot immediately before/after migration confirms all 20 pre-existing application tables preserved. Real HTTP requests against MySQL verified fictional stored consultation consent obtain/reload/withdraw/renew, practitioner/patient denial of audit access, administrator audit viewing/filtering in FR/EN and patient approved-plan access/logout. Negative/failure tests use SQLite :memory: only. No paid provider or microphone request was made.

Real Chrome/responsive closure passed on 12 November 2026 after tooling recovery. Consent obtain/withdraw and enabled/blocked states, admin filters, practitioner/patient denial, approved patient content and POST sign-out/protected redirects were verified without capture or AI calls. All four requested surfaces were inspected in both EN/FR at actual widths 1440/768/390, including a follow-up pass for English account/security notices and English tablet Security Activity. Mobile audit cards and tablet filter wrapping were corrected in the earlier pass; the follow-up needed no application changes. Authenticated HTML private/no-store and headers, plus clean allowed-page consoles, passed. Final Phase 1E.1 regression: 230 PHP tests (3,824 assertions), 99 frontend tests, Vite build; zero failures. Subsequent Phase 1E.2 regression passed 239 PHP tests (3,903 assertions). See phase-1e1-report.md for the exact language/viewport matrix and production limitations.
