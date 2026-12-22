# Phase 1E.2 — Production hosting and data lifecycle architecture

12 November 2026. **Architecture/configuration milestone complete; production launch remains blocked on the decisions below.** No cloud provisioning, deployment, purchase, external email, persistent upload, new clinical feature or compliance certification. The revised standalone brief is applied; Phase 1E.1 closure is accepted and was not repeated in this revision. WAMP records, .env and APP_KEY preserved; no migration required or run.

## Requested completion record

| # | Topic | Delivered / evidence |
|---|---|---|
| 1 | Phase 1E.1 browser closure | [Final report](../phase-1e1-report.md): real practitioner consent/withdrawal, admin audit filters, role denials, approved patient content and POST logout/protection. Widths 1440/768/390, FR/EN; mobile audit cards and tablet filters fixed. No microphone or AI calls. 230 PHP / 3,824 assertions, 99 frontend and build passed before Phase 1E.2. |
| 2 | Official HDS sources | [Research record](hosting-candidates.md): ANS framework/library, official host register, activity-5 FAQ, transition and v2.1 announcement; current L1111-8/R1111 provisions. Accessed 12 Nov 2026. ANS announces December 2026 initial/surveillance/renewal audit applicability; exact promulgated effective date remains unconfirmed due inconsistent announcement. Valid V2.0 certificates are not rejected solely by label during transition. |
| 3 | Hosting candidates | OVHcloud, Scalingo, Clever Cloud, AWS and Scaleway current ANS listings verified; matrix includes service capabilities, limitations, operational complexity/cost category and procurement evidence gaps. |
| 4 | HDS activity scope | Entity vs SKU scope separated. Operation/activity 5 and backup/activity 6 explicitly allocated for contractual review; Sève's own certification obligations unresolved. |
| 5 | Preferred architecture | OVHcloud France app tier + private managed MySQL 8.4-compatible HA/PITR tier; exact product, operator/activity-5, region, backup/activity-6 and contract gates. |
| 6 | Fallback | Scalingo France managed PHP PaaS + HA MySQL; lower operations, but published logical backups do not establish the required recovery target. No automatic failover. |
| 7 | Environment separation | [Architecture](architecture.md): local/testing/staging/production separate data, secrets, IAM; staging fictional only, no casual production-copy workflow. |
| 8 | Runtime | Supported patched PHP-FPM/Nginx, existing Laravel/Blade/Vite, OPcache, artifact builds, shared server sessions for multiple instances; future supervised queue/scheduler; no Kubernetes. |
| 9 | Database | Private TLS MySQL, CA/hostname verification, non-root runtime user and separate short-lived migration principal; encryption/HA/maintenance/capacity evidence required. WAMP is development only. |
| 10 | Backups | [Recovery proposal](backup-and-monitoring.md): encrypted bounded copies, separate recovery credentials/keys, France scope/failure domain, quarterly restore tests and deletion-ledger replay; not implemented on WAMP. |
| 11 | RPO/RTO | RPO <=15 minutes / RTO <=4 hours: PROPOSED / TO BE APPROVED. Requires funded HA/PITR, approved recovery copy, operator coverage and measured restoration; not an SLA. |
| 12 | Secrets | Provider-native reviewed custody/injection where available; PaaS variable assurances must be established. Separate production APP_KEY escrow/version recovery; current key unchanged. |
| 13 | AI production status | [Operation inventory](providers-and-ai.md): Direct OpenAI NOT REVIEWED; OpenRouter DEVELOPMENT ONLY; all flows unapproved for production; production blocked pending contract/region/retention/subprocessor/transfer/HDS/security/legal decisions. |
| 14 | AI kill switch | Implemented config/ai.php, AiAvailable HTTP middleware on all 14 current AI routes and AiAvailability checks in both outbound clients. Production/staging default off. Explicit provider approval required outside development. FR/EN safe 503, no silent provider fallback. |
| 15 | Email | Scaleway TEM/Brevo researched as unapproved candidates; minimal secure links, no clinical content, DNS authentication/privacy/metadata-retention review; no delivery implemented. |
| 16 | Future object storage | Private ownership-scoped interface design, short-lived access, validation/quarantine/scanning, retention and encryption/backup scope; no bucket/adapter/upload feature enabled. |
| 17 | Network boundaries | Dedicated network-architecture.md with OVH target diagram, private tiers, restricted management, allowlisted egress and separate break-glass procedure; architecture.md retains runtime detail. |
| 18 | Administration | Named provider IAM/MFA, restricted management channel and least privilege; no public DB/phpMyAdmin/SSH/RDP or shared root. Design only. |
| 19 | MFA | Owner/admin/practitioner MFA before real-patient production is a mandatory Phase 1E.3 requirement, not implemented in this milestone. |
| 20 | Logs / monitoring | Separate bounded SafeLog, security audit and infrastructure streams; privacy-safe alerts, availability/5xx/DB/storage/backups/cert/auth/audit/AI monitoring, future queue/scheduler checks. No external tracker integrated. |
| 21 | Retention | [Matrix](data-retention-matrix.md): purpose/owner/status/removal/backup treatment for every requested category plus consent. Clinical periods remain unset pending review. |
| 22 | Deletion lifecycle | Human-approved archive/restriction/hold/eligible/purge workflow; backup ledger/replay; no destructive patient deletion. |
| 23 | Patient rights | Identity/controller assessment, access/rectification/restriction/export/erasure review with secure delivery; account closure is separate from clinical erasure. |
| 24 | Subprocessors | [Register](subprocessors.md): legal entity, service/data, region/access/downstream, HDS/DPA/transfer/security status; UNKNOWN where unverified. No production approval invented. |
| 25 | Third-country access | EU datacenter does not establish absence of remote access/foreign-law exposure; current statutory provisions and v2.1 transparency direction documented. |
| 26 | Pipeline | [Release procedure](deployment-checklist.md): Git/tests/build/synthetic staging/human approval/verified backup/reviewed migration/health; current lack of Git metadata is an explicit prerequisite. No CI/deployment connected. |
| 27 | Deployment checklist | All requested legal, hosting, secrets, TLS, DB, backup/restore, monitoring, MFA, AI/email, retention, incident and regression gates included. |
| 28 | Incident response | [Procedure](incident-response.md): account/key/provider/DB/exposure/malicious-access/backup failures; named-contact placeholders and human legal notification assessment. No invented notification deadline. |
| 29 | Continuity | [Plan](business-continuity.md): host/DB/app/key/AI/email outages; saved records remain independent of AI connectivity. No actual DR failover or restoration claimed. |
| 30 | Env template / health / diagnostic | Safe defaults/comments in .env.example only; config/production.php diagnostic declarations; seve:security-check extended, bounded/no secrets/no external probe. /up now minimal JSON liveness, generic production refusal retained. |
| 31 | New tests | Nine isolated feature tests: environment defaults, both client blocks/no outbound, unapproved production providers, local provider behavior, all AI-route guard inventory, translated early 503, manual read/save degradation, minimal health and unsafe-config refusal, bounded diagnostic gaps. |
| 32 | Regression | **239 PHP tests / 3,903 assertions; 99 frontend tests; Vite build and Blade view cache passed; zero failures.** PHPUnit still forces SQLite :memory:/empty DB_URL. Local security diagnostic succeeds while honestly reporting production gaps. WAMP migrate:status confirms existing 000001–000006 applied; no schema changes. |
| 33 | Outstanding decisions | HDS applicability/operation scope and current v2.1 effective date, contracts/DPAs/transfers, provider choice/quote, region/domain, secret custody, MySQL recovery capability, retention/bases/DPIA, RPO/RTO/budget, contacts/on-call, MFA and actual restore/security/deployment exercises. These block production readiness, not completion of this architecture milestone. |

## Files changed

New application files: config/ai.php, config/production.php, app/Services/AI/AiAvailability.php, app/Services/Security/ProductionReadiness.php, app/Http/Middleware/AiAvailable.php, app/Http/Controllers/HealthController.php, tests/Feature/ProductionFoundationTest.php.

Modified application/template files: routes/web.php, bootstrap/app.php, app/Services/AI/OpenAiClient.php, app/Services/AI/OpenRouterClient.php, app/Console/Commands/SecurityCheck.php, lang/fr/poc_voice.php, lang/en/poc_voice.php, .env.example, README.md. Browser closure modifies resources/views/access/security.blade.php only; shared CSS/JS/design and authorization retained.

New documentation: hosting-candidates.md, architecture.md, network-architecture.md, providers-and-ai.md, backup-and-monitoring.md, data-retention-matrix.md, subprocessors.md, deployment-checklist.md, incident-response.md, business-continuity.md, this report. Updated ../phase-1e1-report.md and ../security-review.md to remove the resolved browser blocker and record actual QA.

## Verification and limits

Commands: npm run build; php artisan test --compact; node --test tests/Frontend/*.test.mjs; php artisan seve:security-check; php artisan view:cache; php artisan migrate:status (read-only). Ignored outputs: storage/framework/testing/production-final-*.txt. Focused tests: production-focused.txt. Windows PHP emits the pre-existing missing-Xdebug-DLL warning; PHPUnit reports zero failures despite PowerShell stderr producing a nonzero wrapper exit in some runs.

Real Chrome checks completed Phase 1E.1; new availability features use isolated HTTP/config tests with Http::preventStrayRequests, no paid external provider. No claim of production TLS, backups, certification, cloud reachability, messaging or restore verification from these tests. The diagnostic's region/dates/booleans are declarations, not an infrastructure audit. No legal/contract approval is supplied by configuration flags.

**Stopped after Phase 1E.2. Phase 1E.3 was not implemented.**

## Revised-brief decision validation

This revision retains the existing tested AI switch/health/diagnostic implementation and aligns the default direct OpenAI status to NOT REVIEWED. It adds the five-provider comparison, OVH MySQL 8.4/HA/encrypted continuous PITR evidence, the explicit Scalingo MySQL recovery limitation, mandatory future staff MFA and dedicated network/break-glass document. Preferred OVHcloud / fallback Scalingo is now consistent throughout. RPO <=15 minutes and RTO <=4 hours remain proposed approval gates, not a deployed capability. No Phase 1E.1 browser/security verification was repeated. Updated regression artifacts: storage/framework/testing/production-revised-*.txt.

Revision files: config/ai.php; .env.example; docs/production/hosting-candidates.md, architecture.md, network-architecture.md (new), backup-and-monitoring.md, providers-and-ai.md, subprocessors.md, deployment-checklist.md, data-retention-matrix.md and this report. Existing kill-switch, health, diagnostic services and tests were reused. No migrations, WAMP data, real .env, local APP_KEY or Phase 1E.1 browser checks were changed/repeated.

Revised final regression completed: **239 PHP tests passed / 3,903 assertions / zero failures** (319.64s); **99 frontend tests passed / zero failures**; Vite production build passed (2.54s). Local documentation links passed. `seve:security-check` Artisan process exit code **0** in local mode, with expected production-readiness gaps reported and no secrets printed. Existing missing-Xdebug-DLL startup warning persists; it did not produce a PHPUnit test failure. SQLite :memory: test isolation remains enforced. No provider request, purchase, production restore or infrastructure deployment was performed.
